<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Container;
use LogicException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

// Clase mici folosite doar de acest test.
interface GreeterInterface
{
    public function greet(): string;
}

final class FriendlyGreeter implements GreeterInterface
{
    public function greet(): string
    {
        return 'Salut!';
    }
}

final class Engine
{
}

final class Car
{
    public function __construct(public readonly Engine $engine, public readonly int $wheels = 4)
    {
    }
}

final class ContainerTest extends TestCase
{
    #[TestDox('Construiește automat o clasă din dependențele constructorului')]
    public function testAutowiresConstructorDependencies(): void
    {
        // Arrange
        $container = new Container();

        // Act
        $car = $container->get(Car::class);

        // Assert
        $this->assertInstanceOf(Engine::class, $car->engine);
        $this->assertSame(4, $car->wheels);
    }

    #[TestDox('Întoarce aceeași instanță la cereri repetate')]
    public function testReturnsSameInstance(): void
    {
        // Arrange
        $container = new Container();

        // Act
        $first = $container->get(Car::class);
        $second = $container->get(Car::class);

        // Assert
        $this->assertSame($first, $second);
        $this->assertSame($first->engine, $container->get(Engine::class));
    }

    #[TestDox('Folosește legătura interfață → clasă')]
    public function testUsesInterfaceBinding(): void
    {
        // Arrange
        $container = new Container();
        $container->bind(GreeterInterface::class, FriendlyGreeter::class);

        // Act
        $greeter = $container->get(GreeterInterface::class);

        // Assert
        $this->assertInstanceOf(FriendlyGreeter::class, $greeter);
    }

    #[TestDox('Aruncă LogicException pentru o interfață fără legătură')]
    public function testThrowsForUnboundInterface(): void
    {
        // Arrange
        $container = new Container();

        // Assert
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('lipsește legătura în config/services.php');

        // Act
        $container->get(GreeterInterface::class);
    }
}
