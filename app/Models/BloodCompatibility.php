<?php
/**
 * BloodCompatibility: which red blood cells can be given to which patient (ABO and Rh).
 *
 * A donor matches when the donor's blood carries no antigen (A, B, or Rh "+") that the
 * patient's blood does not have. Plasma follows different rules and is not covered.
 */
class BloodCompatibility
{
    public static function canDonate(string $donorGroup, string $patientGroup): bool
    {
        foreach (['A', 'B', '+'] as $antigen) {
            if (str_contains($donorGroup, $antigen) && !str_contains($patientGroup, $antigen)) {
                return false;
            }
        }
        return true;
    }

    /** Blood groups that can give red cells to this patient, the same group first. */
    public static function donorsFor(string $patientGroup): array
    {
        return self::sameGroupFirst($patientGroup, array_filter(
            Donor::ALLOWED_GROUPS,
            static fn(string $group): bool => self::canDonate($group, $patientGroup)
        ));
    }

    /** Patient blood groups that can receive red cells from this donor, the same group first. */
    public static function patientsFor(string $donorGroup): array
    {
        return self::sameGroupFirst($donorGroup, array_filter(
            Donor::ALLOWED_GROUPS,
            static fn(string $group): bool => self::canDonate($donorGroup, $group)
        ));
    }

    private static function sameGroupFirst(string $group, array $groups): array
    {
        return array_values(array_unique([$group, ...$groups]));
    }
}
