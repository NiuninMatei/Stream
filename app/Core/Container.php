<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Containerul de injectare a dependențelor: creează obiectele din tipurile parametrilor
 * constructorului și ține câte o singură instanță din fiecare pe durata cererii.
 */
final class Container
{
    /** @var array<string, string|Closure> */
    private array $bindings = [];

    /** @var array<string, object> */
    private array $instances = [];

    /**
     * @param string|Closure $concrete clasă concretă sau fabrică fn (Container $c): object
     */
    public function bind(string $abstract, string|Closure $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    public function instance(string $abstract, object $object): void
    {
        $this->instances[$abstract] = $object;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        $concrete = $this->bindings[$id] ?? $id;

        if ($concrete instanceof Closure) {
            $object = $concrete($this);
        } elseif ($concrete !== $id) {
            // Legătură interfață → clasă: se cere clasa, care va fi construită (și ținută minte) la rândul ei.
            $object = $this->get($concrete);
        } else {
            $object = $this->build($id);
        }

        $this->instances[$id] = $object;

        return $object;
    }

    private function build(string $class): object
    {
        if (!class_exists($class) && !interface_exists($class)) {
            throw new LogicException("Nu pot crea {$class}: clasa nu există.");
        }

        // O interfață sau o clasă abstractă nu se poate instanția: are nevoie de o legătură.
        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new LogicException("Nu pot crea {$class}: lipsește legătura în config/services.php.");
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }

        // Fiecare parametru cu tip de clasă se cere containerului, care îl construiește la fel, recursiv (autowiring).
        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new LogicException(
                    "Nu pot crea {$class}: parametrul \${$parameter->getName()} nu are tip de clasă și nici valoare implicită.",
                );
            }
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
