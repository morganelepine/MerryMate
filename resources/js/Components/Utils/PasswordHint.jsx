// For the password input's aria-describedby.
export const PASSWORD_HINT_ID = "password-hint";

// Mirrors the production rule in PasswordRuleServiceProvider.
export default function PasswordHint() {
    return (
        <p id={PASSWORD_HINT_ID} className="mt-1 text-sm text-gray-500">
            Au moins 8 caractères, avec une majuscule, une minuscule, un chiffre
            et un symbole.
        </p>
    );
}
