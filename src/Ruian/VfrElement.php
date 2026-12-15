<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DOMElement;
use DOMNode;
use UnexpectedValueException;

/**
 * One XML element of a VFR file. Children are addressed by local name, because the
 * format gives every kind of element its own namespace for the same names.
 */
final readonly class VfrElement
{
    public function __construct(
        private DOMElement $node,
    ) {}

    public function name(): string
    {
        return (string) $this->node->localName;
    }

    public function text(): string
    {
        return trim($this->node->textContent);
    }

    /**
     * @return list<self>
     */
    public function children(): array
    {
        $children = [];
        for ($child = $this->node->firstChild; $child instanceof DOMNode; $child = $child->nextSibling) {
            if ($child instanceof DOMElement) {
                $children[] = new self($child);
            }
        }

        return $children;
    }

    /**
     * Follows the path of local names, taking the first child of that name at each step.
     */
    public function find(string ...$path): ?self
    {
        $element = $this;
        foreach ($path as $name) {
            $element = array_find($element->children(), static fn(self $child): bool => $child->name() === $name);
            if ($element === null) {
                return null;
            }
        }

        return $element;
    }

    public function get(string ...$path): self
    {
        return (
            $this->find(...$path) ?? throw new UnexpectedValueException(sprintf(
                'VFR element %s has no %s.',
                $this->name(),
                implode('/', $path),
            ))
        );
    }
}
