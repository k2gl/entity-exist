<?php

declare(strict_types=1);

namespace K2gl\Component\Validator\Constraint\EntityExist;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;
use Stringable;

final class AssertEntityNotExistValidator extends ConstraintValidator
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (! $constraint instanceof AssertEntityNotExist) {
            throw new UnexpectedTypeException($constraint, expectedType: AssertEntityNotExist::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (! is_scalar($value) && ! $value instanceof Stringable) {
            throw new UnexpectedValueException($value, expectedType: 'string');
        }

        $data = $this->entityManager->getRepository($constraint->entity)->findOneBy([
            $constraint->property => $value,
        ]);

        if (null !== $data) {
            $this->context->buildViolation($constraint->message)
                          ->setParameters([
                              '%entity%' => $constraint->entity,
                              '%property%' => $constraint->property,
                              '%value%' => (string)$value,
                          ])
                          ->setCode(AssertEntityNotExist::EXIST)
                          ->addViolation();
        }
    }
}
