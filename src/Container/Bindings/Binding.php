<?php
declare(strict_types=1);

namespace Engine\Container\Bindings;

use Closure;
use Engine\Container\Contracts\Qualifier;
use Engine\Container\Exceptions\LifetimeException;
use Engine\Support\Lifetime;

/**
 * Binding
 * -------
 *
 * Represents the binding of an abstract within the container. The abstract can
 * be bound to a concrete implementation, by either class name or instance, or
 * to a factory containing explicit resolution logic.
 *
 * @template TAbstract of object
 */
final readonly class Binding
{
    /**
     * Create a new binding from a builder instance.
     *
     * @param BindingBuilder<TAbstract>                       $builder
     * @param array<string, self<TAbstract>>                  $namedBindings
     * @param array<class-string<Qualifier>, self<TAbstract>> $qualifiedBindings
     *
     * @return self<TAbstract>
     */
    public static function from(
        BindingBuilder $builder,
        array          $namedBindings = [],
        array          $qualifiedBindings = [],
    ): self {
        $concrete = $builder->concrete;
        $aliases  = $builder->aliases;
        $lifetime = $builder->lifetime;

        // A binding holding an instance has that instance as the result of
        // every resolution, so it can only be 'Process'.
        if ($builder->instance !== null) {
            if ($lifetime !== null && $lifetime !== Lifetime::Process) {
                throw LifetimeException::instanceBinding($builder->abstract, $lifetime);
            }

            $lifetime = Lifetime::Process;
        }

        // Only 'Cycle' instances are disposed of, so a disposal callback is
        // only valid on a binding that declares that lifetime itself.
        if ($builder->disposer !== null && $lifetime !== Lifetime::Cycle) {
            throw LifetimeException::disposerWithoutCycle($builder->abstract);
        }

        if ($builder->concrete) {
            /**
             * Ensure that the concrete is also an alias.
             *
             * @var array<class-string<TAbstract>> $aliases
             */
            $aliases = array_merge([$concrete], $aliases);
        }

        return new self(
            $builder->abstract,
            $builder->concrete,
            $builder->instance,
            $aliases,
            $builder->factory,
            $namedBindings,
            $qualifiedBindings,
            $builder->liminal,
            $builder->lazily,
            $lifetime,
            $builder->disposer,
        );
    }

    /**
     * The main class being bound.
     *
     * @var class-string<TAbstract>
     */
    public string $abstract;

    /**
     * The concrete class being bound to.
     *
     * @var class-string<TAbstract>|null
     */
    public ?string $concrete;

    /**
     * The instance being bound to.
     *
     * @var TAbstract|null
     */
    public ?object $instance;

    /**
     * Other classes to alias this binding.
     *
     * @var array<class-string<TAbstract>>
     */
    public array $aliases;

    /**
     * The factory to use when resolving this binding.
     *
     * @var (Closure(): TAbstract)|null
     */
    public ?Closure $factory;

    /**
     * A mapping of child bindings based on their name.
     *
     * @var array<string, self<TAbstract>>
     */
    public array $namedMap;

    /**
     * A mapping of child bindings based on their qualifiers.
     *
     * @var array<class-string<Qualifier>, self<TAbstract>>
     */
    public array $qualifiedMap;

    /**
     * Flag indicating whether this binding should be resolved with a liminal instance.
     *
     * @var bool
     */
    public bool $liminal;

    /**
     * Flag indicating whether this binding should be resolved lazily.
     *
     * @var bool
     */
    public bool $lazily;

    /**
     * The lifetime declared for this binding, or null if none is declared.
     *
     * @var Lifetime|null
     */
    public ?Lifetime $lifetime;

    /**
     * The callback used to dispose of an instance of this binding.
     *
     * @var (Closure(TAbstract): mixed)|null
     */
    public ?Closure $disposer;

    /**
     * @param class-string<TAbstract>                         $abstract
     * @param class-string<TAbstract>|null                    $concrete
     * @param TAbstract|null                                  $instance
     * @param array<class-string<TAbstract>>                  $aliases
     * @param (Closure(): TAbstract)|null                     $factory
     * @param array<string, self<TAbstract>>                  $namedMap
     * @param array<class-string<Qualifier>, self<TAbstract>> $qualifiedMap
     * @param bool                                            $liminal
     * @param bool                                            $lazily
     * @param Lifetime|null                                   $lifetime
     * @param (Closure(TAbstract): mixed)|null                $disposer
     */
    public function __construct(
        string   $abstract,
        ?string  $concrete = null,
        ?object  $instance = null,
        array    $aliases = [],
        ?Closure $factory = null,
        array    $namedMap = [],
        array    $qualifiedMap = [],
        bool     $liminal = false,
        bool     $lazily = false,
        ?Lifetime $lifetime = null,
        ?Closure $disposer = null,
    ) {
        $this->abstract     = $abstract;
        $this->concrete     = $concrete;
        $this->instance     = $instance;
        $this->aliases      = $aliases;
        $this->factory      = $factory;
        $this->namedMap     = $namedMap;
        $this->qualifiedMap = $qualifiedMap;
        $this->liminal      = $liminal;
        $this->lazily       = $lazily;
        $this->lifetime     = $lifetime;
        $this->disposer     = $disposer;
    }

    /**
     * @return bool
     *
     * @phpstan-assert-if-true TAbstract $this->instance
     */
    public function isBoundToInstance(): bool
    {
        return $this->instance !== null;
    }

    /**
     * @return bool
     *
     * @phpstan-assert-if-true \Closure(): TAbstract $this->factory
     */
    public function hasFactory(): bool
    {
        return $this->factory !== null;
    }
}
