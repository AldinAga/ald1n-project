<?php

declare(strict_types=1);

namespace App\Services;

use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Webauthn\AuthenticatorSelectionCriteria;

/**
 * Registration options for Android Restore Credentials. Android creates them without user verification,
 * so the library default "required" can never be satisfied; sign-in already asks for "discouraged".
 * Only the user verification requirement differs from the parent, everything else stays as the library issues it.
 *
 * @author Ald1n <https://ald1n.com>
 */
class RestoreCredentialRegistrationOptions extends GenerateRegistrationOptions
{
    public function authenticatorSelection(): AuthenticatorSelectionCriteria
    {
        return AuthenticatorSelectionCriteria::create(
            authenticatorAttachment: AuthenticatorSelectionCriteria::AUTHENTICATOR_ATTACHMENT_NO_PREFERENCE,
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_DISCOURAGED,
            residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
        );
    }
}
