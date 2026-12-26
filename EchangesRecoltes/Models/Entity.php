<?php
declare(strict_types=1);

namespace Models;

abstract class Entity implements \ArrayAccess
{
    /** Colonnes supplémentaires venant d'une jointure (ex. auteurNom, nbEnAttente). */
    protected array $extra = [];

    abstract public function toArray(): array;

    public function getExtra(string $key, mixed $default = null): mixed
    {
        return $this->extra[$key] ?? $default;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->toArray()[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->toArray()[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Entité en lecture seule : utilisez les setters.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Entité en lecture seule.');
    }
}
