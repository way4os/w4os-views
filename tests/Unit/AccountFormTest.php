<?php

use W4OS\Views\AccountForm;
use W4OS\Views\Contract;

describe('a form of the account of a visitor', function () {
    test('is the one of the contract with the site\'s part done: no field about a page the site does not have, the resend by its own name', function () {
        $contract = new Contract(contract());

        expect(array_column(AccountForm::of($contract, 'register')['fields'], 'name'))->toBe(['firstName', 'lastName', 'email', 'password', 'passwordConfirm', 'model'])
            ->and(array_column(AccountForm::of($contract, 'register', ['terms'])['fields'], 'name'))->toContain('terms')
            ->and(AccountForm::of($contract, 'resend'))->toMatchArray(['operation' => 'requestEmailConfirmation', 'submit' => 'resend_button'])
            ->and(AccountForm::of($contract, 'nothing'))->toBeNull();
    });

    test('says what its page takes from its address, and what to say when it is opened without it', function () {
        $contract = new Contract(contract());
        $reset = AccountForm::of($contract, 'reset');

        expect(AccountForm::fromQuery($reset))->toBe(['token'])
            ->and(AccountForm::fromQuery(AccountForm::of($contract, 'register')))->toBe([])
            ->and(AccountForm::missing($reset, ['token' => '']))->toBe('reset_no_token')
            ->and(AccountForm::missing($reset, ['token' => 't']))->toBeNull()
            // The confirmation says nothing of its own for a page opened without its token
            ->and(AccountForm::missing(AccountForm::of($contract, 'confirm'), []))->toBeNull();
    });

    test('is asked where its operation is: the method, the path under the grid, the type of what is sent', function () {
        $contract = new Contract(contract());

        expect(AccountForm::request(AccountForm::of($contract, 'register')))->toBe(['method' => 'POST', 'path' => '/avatars', 'type' => 'avatars'])
            ->and(AccountForm::request(AccountForm::of($contract, 'reset')))->toBe(['method' => 'POST', 'path' => '/password-resets/complete', 'type' => 'password-resets'])
            ->and(AccountForm::request(AccountForm::of($contract, 'resend')))->toBe(['method' => 'POST', 'path' => '/email-confirmations', 'type' => 'email-confirmations']);
    });
});

describe('what a posted form of the account sends', function () {
    $posted = ['firstName' => ' Ada ', 'lastName' => 'Love', 'email' => 'ada@example.org', 'password' => ' secret12 ', 'passwordConfirm' => ' secret12 ', 'model' => 'Default Ruth', 'terms' => '1'];
    $link = fn (string $form) => "https://example.org/$form?token={token}";

    test('is its fields as typed, a password untouched; never what is typed to check another one, nor what is about a page of the site', function () use ($posted, $link) {
        $form = AccountForm::of(new Contract(contract()), 'register', ['terms']);
        $sent = AccountForm::sent($form, $posted, ['link' => $link]);

        expect($sent['refused'])->toBeNull()
            ->and($sent['attributes'])->toBe(['firstName' => 'Ada', 'lastName' => 'Love', 'email' => 'ada@example.org', 'password' => ' secret12 ', 'model' => 'Default Ruth',
                'confirmEmail' => true, 'link' => 'https://example.org/confirm?token={token}']);
    });

    test('has the email of the account of the site that holds the name asked, for the engine to give it to that account alone', function () use ($posted, $link) {
        $contract = new Contract(contract());
        $asked = [];
        $held = function (string $name) use (&$asked): ?string {
            $asked[] = $name;

            return strtolower($name) === 'ada love' ? 'ada.site@example.org' : null;
        };

        expect(AccountForm::sent(AccountForm::of($contract, 'register'), $posted, ['link' => $link, 'held' => $held])['attributes'])->toMatchArray(['held' => ['email' => 'ada.site@example.org']])
            ->and(AccountForm::sent(AccountForm::of($contract, 'another'), ['firstName' => 'Ada', 'lastName' => 'Love', 'password' => 'x', 'passwordConfirm' => 'x'], ['held' => $held, 'account' => ['email' => 'ada.site@example.org']])['attributes'])
                ->toMatchArray(['email' => 'ada.site@example.org', 'held' => ['email' => 'ada.site@example.org']])
            // A name no account holds, a site that does not say: nothing added
            ->and(AccountForm::sent(AccountForm::of($contract, 'register'), ['firstName' => 'Bob'] + $posted, ['link' => $link, 'held' => $held])['attributes'])->not->toHaveKey('held')
            ->and(AccountForm::sent(AccountForm::of($contract, 'register'), $posted, ['link' => $link])['attributes'])->not->toHaveKey('held')
            ->and($asked)->toBe(['Ada Love', 'Ada Love', 'Bob Love']);
    });

    test('has what the form says the site adds: the link a mail leads to, no mail on a test site, an avatar active at once where the site confirms no email', function () use ($posted, $link) {
        $contract = new Contract(contract());
        $register = AccountForm::of($contract, 'register');

        expect(AccountForm::sent($register, $posted, ['link' => $link, 'sends' => false])['attributes'])->toMatchArray(['confirmEmail' => true, 'link' => 'https://example.org/confirm?token={token}', 'send' => false])
            ->and(array_slice(AccountForm::sent($register, $posted, ['link' => $link, 'confirm' => false])['attributes'], 5))->toBe(['active' => true])
            ->and(AccountForm::sent(AccountForm::of($contract, 'forgot'), ['name' => 'ada@example.org'], ['link' => $link])['attributes'])->toBe(['name' => 'ada@example.org', 'link' => 'https://example.org/reset?token={token}'])
            ->and(AccountForm::sent(AccountForm::of($contract, 'resend'), ['avatar' => 'Ada Love'], ['link' => $link, 'sends' => false])['attributes'])
                ->toBe(['avatar' => 'Ada Love', 'link' => 'https://example.org/confirm?token={token}', 'send' => false])
            ->and(AccountForm::sent(AccountForm::of($contract, 'reset'), ['token' => 't', 'password' => 'new', 'passwordConfirm' => 'new'])['attributes'])->toBe(['token' => 't', 'password' => 'new']);
    });

    test('is refused by the site with the text the form gives: a field left empty, two passwords that differ, terms not agreed', function () use ($posted) {
        $contract = new Contract(contract());
        $register = AccountForm::of($contract, 'register', ['terms']);

        expect(AccountForm::sent($register, ['email' => ''] + $posted))->toBe(['attributes' => [], 'refused' => ['key' => 'error_required', 'field' => 'email']])
            ->and(AccountForm::sent($register, ['passwordConfirm' => 'other'] + $posted)['refused'])->toBe(['key' => 'error_password_match', 'field' => 'passwordConfirm'])
            ->and(AccountForm::sent($register, ['terms' => ''] + $posted)['refused'])->toBe(['key' => 'error_terms', 'field' => 'terms', 'site' => 'terms'])
            // A site without a terms page asks nothing of them
            ->and(AccountForm::sent(AccountForm::of($contract, 'register'), array_diff_key($posted, ['terms' => 1]))['refused'])->toBeNull()
            // The model is not required
            ->and(AccountForm::sent($register, ['model' => ''] + $posted)['attributes'])->not->toHaveKey('model')
            ->and(AccountForm::sent(AccountForm::of($contract, 'reset'), ['password' => 'new', 'passwordConfirm' => 'new'])['refused'])->toBe(['key' => 'reset_no_token', 'field' => 'token']);
    });
});

describe('what the page of one\'s own avatar sends', function () {
    $mine = (new W4OS\Views\Contract(W4OS\Engine\Api\Contract::document()))->listOf('avatars')['pages']['mine'];
    $link = fn (string $page) => "https://example.org/$page?token={token}";

    test('asks a new email to be confirmed by the link mailed to it where the site confirms emails, as the page says', function () use ($mine, $link) {
        expect(AccountForm::itemSends($mine, ['email' => 'new@example.org', 'about' => 'Hi'], ['link' => $link]))
            ->toBe(['email' => 'new@example.org', 'about' => 'Hi', 'confirmEmail' => true, 'link' => 'https://example.org/confirm?token={token}'])
            // No mail on a test site: the link shown instead
            ->and(AccountForm::itemSends($mine, ['email' => 'new@example.org'], ['link' => $link, 'sends' => false]))->toMatchArray(['confirmEmail' => true, 'send' => false])
            // A site that confirms no email, a change without an email, the page of a manager: as they are
            ->and(AccountForm::itemSends($mine, ['email' => 'new@example.org'], ['link' => $link, 'confirm' => false]))->toBe(['email' => 'new@example.org'])
            ->and(AccountForm::itemSends($mine, ['about' => 'Hi'], ['link' => $link]))->toBe(['about' => 'Hi'])
            ->and(AccountForm::itemSends(['after' => 'back'], ['email' => 'new@example.org'], ['link' => $link]))->toBe(['email' => 'new@example.org']);
    });
});

describe('what a form of the account says once its operation answered', function () {
    $avatar = ['data' => ['type' => 'avatars', 'id' => 'u1', 'attributes' => ['name' => 'Ada Love']]];

    test('a registration: the avatar made, the mail to open, the mail that did not leave, the link shown on a test site', function () use ($avatar) {
        $register = AccountForm::of(new Contract(contract()), 'register');
        $given = $avatar + ['meta' => ['emailConfirmation' => 'given', 'confirmation' => ['link' => 'https://example.org/confirm?token=t']]];

        expect(AccountForm::outcome($register, $avatar))->toMatchArray(['outcome' => 'made', 'key' => 'registered', 'level' => 'success', 'params' => ['Ada Love', ''], 'link' => null, 'notice' => null])
            ->and(AccountForm::outcome($register, $avatar)['avatar'])->toBe(['name' => 'Ada Love'])
            ->and(AccountForm::outcome($register, $avatar + ['meta' => ['emailConfirmation' => 'sent']]))->toMatchArray(['outcome' => 'confirm', 'key' => 'registered_confirm', 'level' => 'info'])
            ->and(AccountForm::outcome($register, $avatar + ['meta' => ['emailConfirmation' => 'not sent']]))->toMatchArray(['outcome' => 'notSent', 'key' => 'registered_not_sent', 'level' => 'warning'])
            // A link that confirmed the new email of an avatar: said so, never as a registration
            ->and(AccountForm::outcome(['done' => ['done' => 'confirmed', 'changed' => 'email_changed']], ['data' => ['attributes' => ['name' => 'Ada Love', 'email' => 'new@example.org']], 'meta' => ['emailChanged' => true]]))
                ->toMatchArray(['outcome' => 'changed', 'key' => 'email_changed', 'params' => ['new@example.org'], 'level' => 'success'])
            ->and(AccountForm::outcome(['done' => ['done' => 'confirmed', 'changed' => 'email_changed']], ['data' => ['attributes' => ['name' => 'Ada Love']]]))->toMatchArray(['outcome' => 'done', 'key' => 'confirmed'])
            ->and(AccountForm::outcome($register, $given, false))->toMatchArray(['outcome' => 'test', 'key' => 'registered_test', 'level' => 'info',
                'params' => ['Ada Love', 'https://example.org/confirm?token=t'], 'link' => 1])
            // A test site that confirms no email: the avatar is made
            ->and(AccountForm::outcome($register, $avatar, false)['outcome'])->toBe('made');
    });

    test('the other forms: a mail on its way or the link of a test site, a password changed, an email confirmed', function () use ($avatar) {
        $contract = new Contract(contract());
        $token = ['data' => [['type' => 'email-confirmations', 'attributes' => ['token' => 't', 'link' => 'https://example.org/confirm?token=t']]]];

        expect(AccountForm::outcome(AccountForm::of($contract, 'forgot'), ['meta' => []]))->toMatchArray(['outcome' => 'sent', 'key' => 'forgot_sent', 'level' => 'info', 'link' => null])
            ->and(AccountForm::outcome(AccountForm::of($contract, 'forgot'), [], false))->toMatchArray(['outcome' => 'test', 'key' => 'forgot_test', 'params' => [''], 'link' => null])
            ->and(AccountForm::outcome(AccountForm::of($contract, 'resend'), $token, false))->toMatchArray(['outcome' => 'test', 'key' => 'confirm_resent_test', 'params' => ['https://example.org/confirm?token=t'], 'link' => 0])
            ->and(AccountForm::outcome(AccountForm::of($contract, 'reset'), $avatar))->toMatchArray(['outcome' => 'done', 'key' => 'reset_done', 'level' => 'success', 'params' => ['Ada Love']])
            ->and(AccountForm::outcome(AccountForm::of($contract, 'confirm'), $avatar))->toMatchArray(['outcome' => 'done', 'key' => 'confirmed', 'params' => ['Ada Love']]);
    });

    test('never tells its visitor the problems the form keeps quiet: a forgotten password for a name nobody has says the same as for a known one', function () {
        $contract = new Contract(contract());
        $forgot = AccountForm::of($contract, 'forgot');

        expect(AccountForm::quiet($forgot, 'not-found'))->toBeTrue()
            ->and(AccountForm::quiet($forgot, 'internal-error'))->toBeFalse()
            ->and(AccountForm::quiet(AccountForm::of($contract, 'resend'), 'not-found'))->toBeFalse()
            ->and(AccountForm::outcome($forgot, [], false)['key'])->toBe('forgot_test')
            ->and(AccountForm::outcome($forgot, [])['key'])->toBe('forgot_sent');
    });

    test('with what the engine says it did, in its own words, but for the link of a test site', function () use ($avatar) {
        $contract = new Contract(contract());
        $notice = ['code' => 'mail-sent-if-known', 'detail' => 'If an avatar has it, a mail is on its way.'];

        expect(AccountForm::outcome(AccountForm::of($contract, 'forgot'), ['meta' => ['notice' => $notice]])['notice'])->toBe($notice)
            ->and(AccountForm::outcome(AccountForm::of($contract, 'forgot'), ['meta' => ['notice' => $notice]], false)['notice'])->toBeNull()
            ->and(AccountForm::outcome(AccountForm::of($contract, 'forgot'), ['meta' => ['notice' => 'sent']])['notice'])->toBeNull();
    });
});

describe('the pages of an account lead to each other', function () {
    $signIn = ['links' => [['form' => 'register', 'label' => 'register', 'open' => true], ['form' => 'forgot', 'label' => 'forgot_title']]];
    $register = ['for' => 'no-avatar', 'links' => [['form' => 'signIn', 'label' => 'log_in', 'intro' => 'have_avatar', 'guest' => true]]];

    test('by the links the form says, the ones to show now: the registration while the grid takes new avatars, the sign-in when nobody is signed in', function () use ($signIn, $register) {
        expect(AccountForm::links($signIn))->toBe([['form' => 'register', 'label' => 'register', 'intro' => null], ['form' => 'forgot', 'label' => 'forgot_title', 'intro' => null]])
            ->and(AccountForm::links($signIn, ['open' => false]))->toBe([['form' => 'forgot', 'label' => 'forgot_title', 'intro' => null]])
            ->and(AccountForm::links($register))->toBe([['form' => 'signIn', 'label' => 'log_in', 'intro' => 'have_avatar']])
            ->and(AccountForm::links($register, ['guest' => false]))->toBe([])
            ->and(AccountForm::links([]))->toBe([]);
    });

    test('the registration is never shown to someone who has an avatar; the other forms are', function () use ($signIn, $register) {
        expect(AccountForm::shows($register, false))->toBeTrue()
            ->and(AccountForm::shows($register, true))->toBeFalse()
            ->and(AccountForm::shows($signIn, true))->toBeTrue();
    });

    test('as the contract says them', function () {
        $contract = new Contract(['x-account' => ['register' => ['operation' => 'createAvatar', 'fields' => [], 'for' => 'no-avatar', 'links' => [['form' => 'signIn', 'label' => 'log_in', 'intro' => 'have_avatar', 'guest' => true], ['nothing' => 1]]]]]);
        $form = AccountForm::of($contract, 'register');

        expect($form['for'])->toBe('no-avatar')
            ->and($form['links'])->toBe([['form' => 'signIn', 'label' => 'log_in', 'intro' => 'have_avatar', 'guest' => true]]);
    });
});

describe('another avatar', function () {
    $another = ['operation' => 'createAvatar', 'method' => 'POST', 'path' => '/grids/{grid}/avatars', 'for' => 'avatar', 'settings' => 'avatars',
        'condition' => ['registration' => ['open'], 'allowMultipleAvatars' => [true]],
        'fields' => [
            ['name' => 'firstName', 'type' => 'string', 'required' => true],
            ['name' => 'lastName', 'type' => 'string', 'required' => true],
            ['name' => 'email', 'type' => 'hidden', 'from' => 'account', 'required' => true],
            ['name' => 'password', 'type' => 'secret', 'required' => true],
            ['name' => 'passwordConfirm', 'type' => 'secret', 'required' => true, 'confirms' => 'password', 'mismatch' => 'error_password_match'],
        ],
        'done' => ['made' => 'another_made']];

    test('is shown to someone who has an avatar, while the settings of the avatars meet its condition', function () use ($another) {
        $open = ['registration' => 'open', 'allowMultipleAvatars' => true];

        expect(AccountForm::shows($another, true, $open))->toBeTrue()
            ->and(AccountForm::shows($another, false, $open))->toBeFalse()
            ->and(AccountForm::shows($another, true, ['allowMultipleAvatars' => false] + $open))->toBeFalse()
            ->and(AccountForm::shows($another, true, ['registration' => 'closed'] + $open))->toBeFalse()
            // The settings not read: not shown
            ->and(AccountForm::shows($another, true))->toBeFalse();
    });

    test('sends the email of who makes it, never one typed; refused without one', function () use ($another) {
        $posted = ['firstName' => 'Ada', 'lastName' => 'Second', 'email' => 'typed@example.org', 'password' => 'secret-2', 'passwordConfirm' => 'secret-2'];

        $sent = AccountForm::sent($another, $posted, ['account' => ['email' => 'ada@example.org']]);
        $none = AccountForm::sent($another, $posted);

        expect($sent['refused'])->toBeNull()
            ->and($sent['attributes'])->toBe(['firstName' => 'Ada', 'lastName' => 'Second', 'email' => 'ada@example.org', 'password' => 'secret-2'])
            ->and($none['refused'])->toBe(['key' => 'error_required', 'field' => 'email']);
    });

    test('says once made the avatar made', function () use ($another) {
        $said = AccountForm::outcome($another, ['data' => ['type' => 'avatars', 'attributes' => ['name' => 'Ada Second']]]);

        expect($said)->toMatchArray(['outcome' => 'made', 'key' => 'another_made', 'level' => 'success'])
            ->and($said['params'][0])->toBe('Ada Second');
    });
});
