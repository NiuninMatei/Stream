<?php

declare(strict_types=1);

namespace App\Validation;

use App\Contracts\RuleInterface;
use App\Exceptions\ValidationException;
use App\Validation\Rules\Required;

/**
 * Validează datele unui formular după o listă de reguli pe câmp, fără să știe ce face fiecare regulă.
 */
final class Validator
{
    /**
     * @param array<string, mixed> $data      de obicei Request::postAll()
     * @param array<string, list<RuleInterface>> $rules
     * @param array<string, string> $labels   eticheta din formular, folosită în mesaje
     * @return array<string, string>          doar câmpurile din $rules, ca șiruri; cu trim (în afară de parole)
     * @throws ValidationException            cu prima eroare a fiecărui câmp
     */
    public function validate(array $data, array $rules, array $labels = []): array
    {
        $values = [];
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $this->textValue($data, $field);
            $values[$field] = $value;

            // Un câmp gol fără Required este opțional: regulile lui nu se aplică.
            if ($value === '' && !$this->hasRequiredRule($fieldRules)) {
                continue;
            }

            foreach ($fieldRules as $rule) {
                if (!$rule->passes($value)) {
                    $errors[$field] = $rule->message($labels[$field] ?? $field);
                    break;
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function textValue(array $data, string $field): string
    {
        // Un tablou trimis intenționat (body[]=x) sau octeți care nu formează UTF-8 valid devin '',
        // ca nicio regulă să nu primească altceva decât text, iar baza de date să nu refuze valoarea.
        $value = $data[$field] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        // Parolele se validează exact cum au fost tastate.
        return str_contains($field, 'password') ? $value : trim($value);
    }

    /**
     * @param list<RuleInterface> $rules
     */
    private function hasRequiredRule(array $rules): bool
    {
        foreach ($rules as $rule) {
            if ($rule instanceof Required) {
                return true;
            }
        }

        return false;
    }
}
