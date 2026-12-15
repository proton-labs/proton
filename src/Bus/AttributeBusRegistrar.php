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
            $method = $this->resolveMethodName($handler, $instance->method, CommandHandler::class, 'handle');
            $messageClass = $instance->command ?? $this->inferParameterType($reflection->getMethod($method), Command::class);

            $this->commandBus?->register($messageClass, $handler->$method(...));
        }

        foreach ($reflection->getAttributes(AsQueryHandler::class) as $attr) {
            $instance = $attr->newInstance();
            $method = $this->resolveMethodName($handler, $instance->method, QueryHandler::class, 'ask');
            $messageClass = $instance->query ?? $this->inferParameterType($reflection->getMethod($method), Query::class);

            $this->queryBus?->register($messageClass, $handler->$method(...));
        }

        foreach ($reflection->getAttributes(AsEventListener::class) as $attr) {
            $instance = $attr->newInstance();
            $method = $this->resolveMethodName($handler, $instance->method, EventListener::class, 'handle');
            $messageClass = $instance->event ?? $this->inferParameterType($reflection->getMethod($method), DomainEvent::class);

            $this->eventBus?->subscribe($messageClass, $handler->$method(...));
        }
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function registerMethodAttributes(object $handler, ReflectionClass $reflection): void
    {
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $methodName = $method->getName();

            foreach ($method->getAttributes(AsCommandHandler::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->command ?? $this->inferParameterType($method, Command::class);
                $this->commandBus?->register($messageClass, $handler->$methodName(...));
            }

            foreach ($method->getAttributes(AsQueryHandler::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->query ?? $this->inferParameterType($method, Query::class);
                $this->queryBus?->register($messageClass, $handler->$methodName(...));
            }

            foreach ($method->getAttributes(AsEventListener::class, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
                $messageClass = $attr->newInstance()->event ?? $this->inferParameterType($method, DomainEvent::class);
                $this->eventBus?->subscribe($messageClass, $handler->$methodName(...));
            }
        }
    }

    private function resolveMethodName(object $handler, string $configuredMethod, string $contractInterface, string $contractMethod): string
    {
        if ($configuredMethod === '__invoke' && $handler instanceof $contractInterface && !method_exists($handler, '__invoke')) {
            return $contractMethod;
        }

        if (!method_exists($handler, $configuredMethod)) {
            throw new InvalidArgumentException(sprintf('Method %s::%s() does not exist.', $handler::class, $configuredMethod));
        }

        return $configuredMethod;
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
