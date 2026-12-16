<?php

declare(strict_types=1);

namespace K2gl\Component\Validator\Constraint\EntityExist\Test;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Generator;
use K2gl\Component\Validator\Constraint\EntityExist\AssertEntityNotExist;
use K2gl\Component\Validator\Constraint\EntityExist\AssertEntityNotExistValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

use function K2gl\PHPUnitFluentAssertions\fact;

class AssertEntityNotExistValidatorTest extends TestCase
{
    private MockObject $entityManager;

    private MockObject $context;

    private AssertEntityNotExistValidator $assertEntityNotExistValidator;

    protected function setUp(): void
    {
        $this->entityManager = $this->getMockBuilder(EntityManagerInterface::class)->getMock();
        $this->context       = $this->getMockBuilder(ExecutionContextInterface::class)->getMock();

        $this->assertEntityNotExistValidator = new AssertEntityNotExistValidator($this->entityManager);
        $this->assertEntityNotExistValidator->initialize($this->context);
    }

    public function testValidateWithWrongConstraint(): void
    {
        // assert
        $this->context->expects(self::never())->method('buildViolation');
        $this->entityManager->expects(self::never())->method('getRepository');

        // act + assert
        fact(fn () => $this->assertEntityNotExistValidator->validate('foo', new NotNull))
            ->throws(UnexpectedTypeException::class);
    }

    public function testValidateValidEntity(): void
    {
        // arrange
        $repository = $this->createMock(EntityRepository::class);
        $assertEntityNotExist = new AssertEntityNotExist(entity: 'App\Entity\User');

        // assert
        $this->context->expects(self::never())->method('buildViolation');

        $repository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => 'foo'])
            ->willReturn(null);

        $this->entityManager
            ->expects(self::once())
            ->method('getRepository')
            ->with('App\Entity\User')
            ->willReturn($repository);

        // act
        $this->assertEntityNotExistValidator->validate('foo', $assertEntityNotExist);
    }

    #[DataProvider('getEmptyOrNull')]
    public function testValidateSkipsIfValueEmptyOrNull(?string $value): void
    {
        // arrange
        $repository = $this->createMock(EntityRepository::class);
        $assertEntityNotExist = new AssertEntityNotExist(entity: 'App\Entity\User');

        // assert
        $this->context->expects(self::never())->method('buildViolation');

        $repository
            ->expects($this->exactly(0))
            ->method('findOneBy')
            ->with(['id' => $value])
            ->willReturn(null);

        $this->entityManager
            ->expects($this->exactly(0))
            ->method('getRepository')
            ->with('App\Entity\User')
            ->willReturn($repository);

        // act
        $this->assertEntityNotExistValidator->validate($value, $assertEntityNotExist);
    }

    public function testValidateValidEntityWithCustomProperty(): void
    {
        // arrange
        $repository = $this->createMock(EntityRepository::class);
        $assertEntityNotExist = new AssertEntityNotExist(entity: 'App\Entity\User', property: 'uuid');

        // assert
        $this->context->expects(self::never())->method('buildViolation');

        $repository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['uuid' => 'foo'])
            ->willReturn(null);

        $this->entityManager
            ->expects(self::once())
            ->method('getRepository')
            ->with('App\Entity\User')
            ->willReturn($repository);

        // act
        $this->assertEntityNotExistValidator->validate('foo', $assertEntityNotExist);
    }

    public function testValidateInvalidEntity(): void
    {
        // arrange
        $repository = $this->createMock(EntityRepository::class);
        $user = new class () {};
        $assertEntityNotExist = new AssertEntityNotExist(entity: 'App\Entity\User');

        // assert
        $violationBuilder = $this->getMockBuilder(ConstraintViolationBuilderInterface::class)->getMock();
        $violationBuilder
            ->expects(self::once())
            ->method('setParameters')
            ->with([
                '%entity%' => 'App\\Entity\\User',
                '%property%' => 'id',
                '%value%' => 'foo',
            ])
            ->willReturnSelf();

        $this->context->expects(self::once())->method('buildViolation')->willReturn($violationBuilder);

        $repository
            ->expects(self::once())
            ->method('findOneBy')
            ->willReturn($user);

        $this->entityManager
            ->expects(self::once())
            ->method('getRepository')
            ->willReturn($repository);

        // act
        $this->assertEntityNotExistValidator->validate('foo', $assertEntityNotExist);
    }

    public static function getEmptyOrNull(): Generator
    {
        yield [''];
        yield [null];
    }
}
