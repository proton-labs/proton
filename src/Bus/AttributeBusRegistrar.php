<?php

declare(strict_types=1);

namespace Proton\Bus;

use InvalidArgumentException;
use Proton\Attribute\AsCommandHandler;
use Proton\Attribute\AsEventListener;
use Proton\Attribute\AsQueryHandler;
use Proton\Command\Command;
use Proton\Command\CommandHandler;
use Proton\Event\DomainEvent;
use Proton\Event\EventListener;
use Proton\Query\Query;
use Proton\Query\QueryHandler;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

final readonly class AttributeBusRegistrar
{
    public function __construct(
        private ?InMemoryCommandBus $commandBus = null,
        private ?InMemoryQueryBus $queryBus = null,
        private ?InMemoryEventBus $eventBus = null,
    ) {}

    public function register(object ...$handlers): void
    {
        foreach ($handlers as $handler) {
            $reflection = new ReflectionClass($handler);

            $this->registerClassAttributes($handler, $reflection);
            $this->registerMethodAttributes($handler, $reflection);
        }
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function registerClassAttributes(object $handler, ReflectionClass $reflection): void
    {
        foreach ($reflection->getAttributes(AsCommandHandler::class) as $attr) {
            $instance = $attr->newInstance();
            $method = $this->resolveMethod($handler, $reflection, $instance->method, CommandHandler::class, 'handle');
            $messageClass = $instance->command ?? $this->inferParameterType($method, Command::class);

            $this->commandBus?->register($messageClass, $method->getClosure($handler));
        }

        foreach ($reflection->getAttributes(AsQueryHandler::class) as $attr) {
            $instance = $attr->newInstance();
            $method = $this->resolveMethod($handler, $reflection, $instance->method, QueryHandler::class, 'ask');
            $messageClass = $instance->query ?? $this->inferParameterType($method, Query::class);

            $this->queryBus?->register($messageClass, $method->getClosure($handler));
        }

        foreach ($reflection->getAttributes(AsEventListener::class) as $attr) {
            $instance = $attr->newInstance();
            $method = $this->resolveMethod($handler, $reflection, $instance->method, EventListener::class, 'handle');
            $messageClass = $instance->event ?? $this->inferParameterType($method, DomainEvent::class);

            $this->eventBus?->subscribe($messageClass, $method->getClosure($handler));
        }
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function registerMethodAttributes(object $handler, ReflectionClass $reflection): void
    {
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(AsCommandHandler::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->command ?? $this->inferParameterType($method, Command::class);
                $this->commandBus?->register($messageClass, $method->getClosure($handler));
            }

            foreach ($method->getAttributes(AsQueryHandler::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->query ?? $this->inferParameterType($method, Query::class);
                $this->queryBus?->register($messageClass, $method->getClosure($handler));
            }

            foreach ($method->getAttributes(AsEventListener::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->event ?? $this->inferParameterType($method, DomainEvent::class);
                $this->eventBus?->subscribe($messageClass, $method->getClosure($handler));
            }
        }
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function resolveMethod(
        object $handler,
        ReflectionClass $reflection,
        string $configuredMethod,
        string $contractInterface,
        string $contractMethod,
    ): ReflectionMethod {
        $methodName = ($configuredMethod === '__invoke' && $handler instanceof $contractInterface && !$reflection->hasMethod('__invoke'))
            ? $contractMethod
            : $configuredMethod;

        if (!$reflection->hasMethod($methodName)) {
            throw new InvalidArgumentException(sprintf('Method %s::%s() does not exist.', $handler::class, $methodName));
        }

        return $reflection->getMethod($methodName);
    }

    /**
     * @template T of object
     * @param class-string<T> $expectedContract
     * @return class-string<T>
     */
    private function inferParameterType(ReflectionMethod $method, string $expectedContract): string
    {
        $parameters = $method->getParameters();

        if ($parameters === []) {
            throw new InvalidArgumentException(sprintf(
                'Cannot infer message type from %s::%s(): method has no parameters.',
                $method->getDeclaringClass()->getName(),
                $method->getName(),
            ));
        }

        $type = $parameters[0]->getType();

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            throw new InvalidArgumentException(sprintf(
                'First parameter of %s::%s() must be a named class/interface type.',
                $method->getDeclaringClass()->getName(),
                $method->getName(),
            ));
        }

        /** @var class-string<T> $typeName */
        $typeName = $type->getName();

        if (!is_a($typeName, $expectedContract, true)) {
            throw new InvalidArgumentException(sprintf(
                'Parameter type %s in %s::%s() must implement/extend %s.',
                $typeName,
                $method->getDeclaringClass()->getName(),
                $method->getName(),
                $expectedContract,
            ));
        }

        return $typeName;
    }
}
