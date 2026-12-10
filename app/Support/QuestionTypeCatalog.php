<?php

namespace App\Support;

final class QuestionTypeCatalog
{
    public const OTHER = 'other';

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'identification' => 'Identification',
            'availability' => 'Availability',
            'pharmacokinetics' => 'Pharmacokinetics',
            'pregnancy_nursing' => 'Pregnancy/ Nursing',
            'interaction' => 'Interaction',
            'formulation' => 'Formulation',
            'adr_side_effects' => 'ADR/ Side Effects',
            'toxicity_poisoning' => 'Toxicity/Poisoning',
            'dosage_administration' => 'Dosage/Administration',
            'therapeutic_use_efficacy_indication' => 'Therapeutic Use/Efficacy/Indication',
            'compatibility_stability' => 'Compatibility/Stability',
            'herbal_conventional_medicines' => 'Herbal/Conventional Medicines',
            'storage' => 'Storage',
            'contraindication_precaution' => 'Contraindication/Precaution',
            'legal_regulatory_law' => 'Legal/Regulatory/Law',
            'cost_pharmacoeconomics' => 'Cost/Pharmacoeconomics',
            'pharmacology_mechanism_of_action' => 'Pharmacology/Mechanism of action',
            'alternative_medicine' => 'Alternative Medicine',
            'compounding' => 'Compounding',
            self::OTHER => 'อื่นๆ (โปรดระบุ)',
        ];
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_keys(self::options());
    }

    public static function isValid(string $value): bool
    {
        return array_key_exists($value, self::options());
    }
}
