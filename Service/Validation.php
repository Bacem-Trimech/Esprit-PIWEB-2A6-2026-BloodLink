<?php
declare(strict_types=1);

function champ(array $data, string $name, bool $trim = true): string
{
    $value = $data[$name] ?? '';
    if (!is_string($value)) {
        throw new DomainException('Format de saisie invalide.');
    }
    return $trim ? trim($value) : $value;
}

function identifiant(array $data, string $name, bool $facultatif = false): ?int
{
    $value = champ($data, $name);
    if ($facultatif && $value === '') {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new DomainException('Sélectionnez une référence valide.');
    }
    return $id;
}

function dateValide(string $value): bool
{
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}
