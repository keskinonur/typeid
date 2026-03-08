<?php

declare(strict_types=1);

namespace TypeId\Symfony\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use TypeId\Exception\TypeIdException;
use TypeId\TypeId;

final class TypeIdConstraintValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof TypeIdConstraint) {
            throw new UnexpectedTypeException($constraint, TypeIdConstraint::class);
        }

        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', (string) $value)
                ->addViolation();
            return;
        }

        try {
            $typeId = TypeId::parse($value);
        } catch (TypeIdException) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
            return;
        }

        if ($constraint->prefix !== null && $typeId->prefix() !== $constraint->prefix) {
            $this->context->buildViolation($constraint->prefixMessage)
                ->setParameter('{{ expected }}', $constraint->prefix)
                ->setParameter('{{ actual }}', $typeId->prefix())
                ->addViolation();
        }
    }
}
