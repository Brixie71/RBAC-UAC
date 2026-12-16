<?php

namespace App\Services\Authorization;

final class EffectivePermission
{
    private function __construct(
        private readonly int $allow,
        private readonly int $deny,
    ) {}

    public static function fromMasks(int $allow, int $deny): self
    {
        $verbMask = Allow::ALL->value;

        return new self($allow & $verbMask, $deny & $verbMask);
    }

    public static function admin(): self
    {
        return new self(Allow::ALL->value, 0);
    }

    /**
     * The effective bitmask: allow bits that are not denied by any level.
     */
    public function value(): int
    {
        return $this->allow & ~$this->deny & Allow::ALL->value;
    }

    public function allows(Allow $allow): bool
    {
        $mask = $allow->value;

        return ($this->value() & $mask) === $mask;
    }

    public function canAdd(): bool
    {
        return $this->allows(Allow::ADD);
    }

    public function canDelete(): bool
    {
        return $this->allows(Allow::DELETE);
    }

    public function canEdit(): bool
    {
        return $this->allows(Allow::EDIT);
    }

    public function canList(): bool
    {
        return $this->allows(Allow::LIST);
    }

    public function canAdmin(): bool
    {
        return $this->allows(Allow::ADMIN);
    }

    public function canView(): bool
    {
        return $this->allows(Allow::VIEW);
    }

    public function canSearch(): bool
    {
        return $this->allows(Allow::SEARCH);
    }

    public function canImport(): bool
    {
        return $this->allows(Allow::IMPORT);
    }

    public function canLookup(): bool
    {
        return $this->allows(Allow::LOOKUP);
    }

    public function canPush(): bool
    {
        return $this->allows(Allow::PUSH);
    }

    public function canExport(): bool
    {
        return $this->allows(Allow::EXPORT);
    }
}
