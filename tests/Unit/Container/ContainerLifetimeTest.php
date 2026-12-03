<?php
declare(strict_types=1);

namespace Tests\Unit\Container;

use Engine\Container\Attributes\Provide;
use Engine\Container\Bindings\Binding;
use Engine\Container\Bindings\BindingCatalogue;
use Engine\Container\Container;
use Engine\Container\Exceptions\DependencyResolutionException;
use Engine\Container\Exceptions\DisposalException;
use Engine\Container\Exceptions\LifetimeException;
use Engine\Container\Resolution;
use Engine\Container\Resolvers\GenericResolver;
use Engine\Container\Resolvers\ProviderResolver;
use Engine\Container\Resolvers\ResolverCatalogue;
use Engine\Support\Lifetime;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use Tests\Unit\Container\Fixtures\BothLifetimesClass;
use Tests\Unit\Container\Fixtures\ClassWithAbstractProvider;
use Tests\Unit\Container\Fixtures\ClassWithMethods;
use Tests\Unit\Container\Fixtures\ClassWithMissingProvider;
use Tests\Unit\Container\Fixtures\ClassWithProvider;
use Tests\Unit\Container\Fixtures\ClassWithUnprovidableProvider;
use Tests\Unit\Container\Fixtures\DisposableCycleClass;
use Tests\Unit\Container\Fixtures\DisposableCycleParent;
use Tests\Unit\Container\Fixtures\DisposableProcessClass;
use Tests\Unit\Container\Fixtures\DisposableTransientClass;
use Tests\Unit\Container\Fixtures\DisposalLog;
use Tests\Unit\Container\Fixtures\LazyClass;
use Tests\Unit\Container\Fixtures\LazyCycleClass;
use Tests\Unit\Container\Fixtures\LazyCycleClassWithoutProperties;
use Tests\Unit\Container\Fixtures\LazyDisposableCycleClass;
use Tests\Unit\Container\Fixtures\PerCycleClass;
use Tests\Unit\Container\Fixtures\PerCycleInterface;
use Tests\Unit\Container\Fixtures\PerProcessClass;
use Tests\Unit\Container\Fixtures\PerProcessImplementation;
use Tests\Unit\Container\Fixtures\ThrowingDisposableCycleClass;
use WeakReference;

#[Group('unit'), Group('container'), Group('lifetimes')]
class ContainerLifetimeTest extends TestCase
{
    protected function setUp(): void
    {
        DisposalLog::$entries = [];
    }

    // -------------------------------------------------------------------------
    // Lifetimes
    // -------------------------------------------------------------------------

    /**
     * - A 'Process' instance is resolved once and held across cycles.
     */
    #[Test]
    public function processInstanceIsTheSameAcrossTwoCycles(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $first = $container->resolve(Resolution::for(PerProcessClass::class));
        $container->closeCycle();

        $container->openCycle();
        $second = $container->resolve(Resolution::for(PerProcessClass::class));
        $container->closeCycle();

        $this->assertSame($first, $second);
    }

    /**
     * - A 'Cycle' instance is the same within a cycle, and each cycle resolves its own.
     */
    #[Test]
    public function cycleInstanceIsTheSameWithinACycleAndDistinctAcrossCycles(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $first      = $container->resolve(Resolution::for(PerCycleClass::class));
        $firstAgain = $container->resolve(Resolution::for(PerCycleClass::class));
        $container->closeCycle();

        $container->openCycle();
        $second = $container->resolve(Resolution::for(PerCycleClass::class));
        $container->closeCycle();

        $this->assertSame($first, $firstAgain);
        $this->assertNotSame($first, $second);
    }

    /**
     * - A lifetime declared on a binding overrides the class attribute, so a 'PerCycle'
     *   class bound as 'Process' resolves outside a cycle and is held across cycles.
     */
    #[Test]
    public function bindingLifetimeOverridesClassAttribute(): void
    {
        $container = $this->buildContainer(
            new Binding(PerCycleClass::class, lifetime: Lifetime::Process),
        );

        $first = $container->resolve(Resolution::for(PerCycleClass::class));

        $container->openCycle();
        $second = $container->resolve(Resolution::for(PerCycleClass::class));
        $container->closeCycle();

        $this->assertSame($first, $second);
    }

    /**
     * - A binding's declared lifetime also overrides an abstract and concrete class that
     *   declare different lifetimes, so they do not throw.
     */
    #[Test]
    public function bindingLifetimeAllowsAbstractAndConcreteToDisagree(): void
    {
        $container = $this->buildContainer(
            new Binding(PerCycleInterface::class, concrete: PerProcessImplementation::class, lifetime: Lifetime::Transient),
        );

        $first  = $container->resolve(Resolution::for(PerCycleInterface::class));
        $second = $container->resolve(Resolution::for(PerCycleInterface::class));

        $this->assertNotSame($first, $second);
    }

    /**
     * - An abstract and its concrete class declaring different lifetimes throw.
     */
    #[Test]
    public function abstractAndConcreteDeclaringDifferentLifetimesThrow(): void
    {
        $container = $this->buildContainer(
            new Binding(PerCycleInterface::class, concrete: PerProcessImplementation::class),
        );

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage(sprintf(
            'The class "%s" declares the "Cycle" lifetime, but its concrete class "%s" declares "Process"',
            PerCycleInterface::class,
            PerProcessImplementation::class,
        ));

        $container->resolve(Resolution::for(PerCycleInterface::class));
    }

    /**
     * - A class carrying both lifetime attributes throws.
     */
    #[Test]
    public function classCarryingBothLifetimeAttributesThrows(): void
    {
        $container = $this->buildContainer();

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage(sprintf(
            'The class "%s" cannot declare both the "Process" and "Cycle" lifetimes',
            BothLifetimesClass::class,
        ));

        $container->resolve(Resolution::for(BothLifetimesClass::class));
    }

    // -------------------------------------------------------------------------
    // Liminality
    // -------------------------------------------------------------------------

    /**
     * - A liminal resolution of a class with no binding would be 'Transient', so is
     *   held weakly as 'Process': the same while alive, and collected once released.
     */
    #[Test]
    public function liminalClassWithNoBindingIsHeldWeakly(): void
    {
        $container = $this->buildContainer();

        $first  = $container->resolve(Resolution::for(ClassWithMethods::class)->liminal());
        $second = $container->resolve(Resolution::for(ClassWithMethods::class)->liminal());

        $this->assertSame($first, $second);

        $weak = WeakReference::create($first);
        unset($first, $second);
        gc_collect_cycles();

        $this->assertNull($weak->get());
    }

    /**
     * - A liminal resolution of a 'Cycle' class stays 'Cycle': it needs a cycle open,
     *   and each cycle resolves its own instance.
     */
    #[Test]
    public function liminalCycleResolutionStaysCycle(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $first = $container->resolve(Resolution::for(PerCycleClass::class)->liminal());
        $container->closeCycle();

        $container->openCycle();
        $second = $container->resolve(Resolution::for(PerCycleClass::class)->liminal());
        $container->closeCycle();

        $this->assertNotSame($first, $second);

        $this->expectException(LifetimeException::class);

        $container->resolve(Resolution::for(PerCycleClass::class)->liminal());
    }

    // -------------------------------------------------------------------------
    // Cycles
    // -------------------------------------------------------------------------

    /**
     * - Opening and closing a cycle is reported by inCycle().
     */
    #[Test]
    public function inCycleReportsWhetherACycleIsOpen(): void
    {
        $container = $this->buildContainer();

        $this->assertFalse($container->inCycle());

        $container->openCycle();

        $this->assertTrue($container->inCycle());

        $container->closeCycle();

        $this->assertFalse($container->inCycle());
    }

    /**
     * - Resolving a 'Cycle' lifetime with no cycle open throws.
     */
    #[Test]
    public function resolvingCycleLifetimeWithNoCycleOpenThrows(): void
    {
        $container = $this->buildContainer();

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage(sprintf(
            'Cannot resolve "%s" with the "Cycle" lifetime when no cycle is open',
            PerCycleClass::class,
        ));

        $container->resolve(Resolution::for(PerCycleClass::class));
    }

    /**
     * - A lazy resolution of a 'Cycle' lifetime with no cycle open is given a lazy proxy,
     *   since a lazy proxy has no lifetime of its own.
     */
    #[Test]
    public function lazyCycleResolutionWithNoCycleOpenIsGivenAProxy(): void
    {
        $container = $this->buildContainer();

        $proxy = $container->resolve(Resolution::for(LazyCycleClass::class));

        $this->assertTrue(new ReflectionClass(LazyCycleClass::class)->isUninitializedLazyObject($proxy));
    }

    /**
     * - A lazy resolution of a 'Cycle' lifetime while the cycle is closing is given a new
     *   lazy proxy rather than the closing cycle's instance, and using it throws.
     */
    #[Test]
    public function lazyCycleResolutionWhileClosingIsGivenAProxy(): void
    {
        $container = null;
        $proxy     = null;
        $container = $this->buildContainer(
            new Binding(
                ClassWithMethods::class,
                lifetime: Lifetime::Cycle,
                disposer: static function () use (&$container, &$proxy): void {
                    $proxy = $container->resolve(Resolution::for(LazyCycleClass::class));
                    $proxy->value;
                },
            ),
        );

        $container->openCycle();
        $container->resolve(Resolution::for(LazyCycleClass::class), true);
        $container->resolve(Resolution::for(ClassWithMethods::class));

        try {
            $container->closeCycle();
            $this->fail('Closing the cycle should have thrown.');
        } catch (DisposalException $e) {
            $this->assertInstanceOf(LifetimeException::class, $e->failures[0]);
            $this->assertSame(
                sprintf('Cannot resolve "%s" with the "Cycle" lifetime while the cycle is closing', LazyCycleClass::class),
                $e->failures[0]->getMessage(),
            );
        }

        $this->assertTrue(new ReflectionClass(LazyCycleClass::class)->isUninitializedLazyObject($proxy));
    }

    /**
     * - A lazy proxy of a 'Cycle' lifetime created with no cycle open resolves its
     *   instance in whichever cycle is open when it is first used.
     */
    #[Test]
    public function lazyCycleProxyCreatedWithNoCycleOpenResolvesWhenUsedInACycle(): void
    {
        $container = $this->buildContainer();

        $proxy = $container->resolve(Resolution::for(LazyCycleClass::class));

        $container->openCycle();

        $this->assertSame('initialised', $proxy->value);
        $this->assertFalse(new ReflectionClass(LazyCycleClass::class)->isUninitializedLazyObject($proxy));
    }

    /**
     * - A lazy 'Cycle' class with no properties is given no lazy proxy, so it is resolved
     *   eagerly and throws with no cycle open.
     */
    #[Test]
    public function lazyCycleClassWithoutPropertiesThrowsWithNoCycleOpen(): void
    {
        $container = $this->buildContainer();

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage(sprintf(
            'Cannot resolve "%s" with the "Cycle" lifetime when no cycle is open',
            LazyCycleClassWithoutProperties::class,
        ));

        $container->resolve(Resolution::for(LazyCycleClassWithoutProperties::class));
    }

    /**
     * - A lazy proxy of a 'Cycle' lifetime throws when it is first used with no cycle
     *   open.
     */
    #[Test]
    public function lazyCycleProxyThrowsWhenFirstUsedWithNoCycleOpen(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $proxy = $container->resolve(Resolution::for(LazyCycleClass::class));
        $container->closeCycle();

        $this->assertTrue(new ReflectionClass(LazyCycleClass::class)->isUninitializedLazyObject($proxy));

        $this->expectException(LifetimeException::class);

        $proxy->value;
    }

    /**
     * - Two lazy resolutions of a 'Process' class give two lazy proxies, which forward to
     *   one instance.
     */
    #[Test]
    public function twoLazyResolutionsOfAProcessClassForwardToOneInstance(): void
    {
        $container = $this->buildContainer(new Binding(LazyClass::class));
        $reflector = new ReflectionClass(LazyClass::class);

        $first  = $container->resolve(Resolution::for(LazyClass::class));
        $second = $container->resolve(Resolution::for(LazyClass::class));

        $this->assertNotSame($first, $second);
        $this->assertTrue($reflector->isUninitializedLazyObject($first));
        $this->assertTrue($reflector->isUninitializedLazyObject($second));
        $this->assertSame($reflector->initializeLazyObject($first), $reflector->initializeLazyObject($second));
    }

    /**
     * - A lazy proxy of a 'Cycle' class that is never accessed constructs nothing, so
     *   there is nothing to dispose of when the cycle closes.
     */
    #[Test]
    public function neverAccessedLazyCycleProxyConstructsNothingAndIsNotDisposed(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $container->resolve(Resolution::for(LazyDisposableCycleClass::class));
        $container->closeCycle();

        $this->assertSame([], DisposalLog::$entries);
    }

    /**
     * - A lazy proxy of a 'Cycle' class that is accessed has its instance disposed of when
     *   the cycle closes.
     */
    #[Test]
    public function accessedLazyCycleProxyIsDisposedOfWhenTheCycleCloses(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $proxy = $container->resolve(Resolution::for(LazyDisposableCycleClass::class));
        $proxy->value;
        $container->closeCycle();

        $this->assertSame(['constructed', 'disposed'], DisposalLog::$entries);
    }

    /**
     * - Opening a cycle while one is open throws, since cycles do not nest.
     */
    #[Test]
    public function openingACycleWhileOneIsOpenThrows(): void
    {
        $container = $this->buildContainer();
        $container->openCycle();

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage('Cannot open a cycle while one is already open');

        $container->openCycle();
    }

    /**
     * - Closing a cycle with none open throws.
     */
    #[Test]
    public function closingACycleWithNoneOpenThrows(): void
    {
        $container = $this->buildContainer();

        $this->expectException(LifetimeException::class);
        $this->expectExceptionMessage('Cannot close a cycle when none is open');

        $container->closeCycle();
    }

    /**
     * - Resolving a 'Cycle' lifetime during disposal throws, so the failure is carried
     *   by the disposal exception.
     */
    #[Test]
    public function resolvingCycleLifetimeDuringDisposalThrows(): void
    {
        $container = null;
        $container = $this->buildContainer(
            new Binding(
                ClassWithMethods::class,
                lifetime: Lifetime::Cycle,
                disposer: static function () use (&$container): void {
                    $container->resolve(Resolution::for(PerCycleClass::class));
                },
            ),
        );

        $container->openCycle();
        $container->resolve(Resolution::for(ClassWithMethods::class));

        try {
            $container->closeCycle();
            $this->fail('Closing the cycle should have thrown.');
        } catch (DisposalException $e) {
            $this->assertInstanceOf(LifetimeException::class, $e->failures[0]);
            $this->assertSame(
                sprintf('Cannot resolve "%s" with the "Cycle" lifetime while the cycle is closing', PerCycleClass::class),
                $e->failures[0]->getMessage(),
            );
        }

        $this->assertFalse($container->inCycle());
    }

    // -------------------------------------------------------------------------
    // Disposal
    // -------------------------------------------------------------------------

    /**
     * - Disposal runs from the last constructed 'Cycle' instance to the first, so an
     *   instance is disposed of before the dependencies it resolved eagerly, and
     *   'Process' and 'Transient' instances are skipped.
     */
    #[Test]
    public function disposalRunsFromLastConstructedToFirstAndSkipsOtherLifetimes(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $container->resolve(Resolution::for(DisposableProcessClass::class));
        $container->resolve(Resolution::for(DisposableCycleParent::class));
        $container->resolve(Resolution::for(DisposableTransientClass::class));
        $container->closeCycle();

        $this->assertSame(
            [DisposableCycleParent::class, DisposableCycleClass::class],
            DisposalLog::$entries,
        );
    }

    /**
     * - A cached 'Cycle' instance is disposed of once, however often it is resolved.
     */
    #[Test]
    public function cachedCycleInstanceIsDisposedOfOnce(): void
    {
        $container = $this->buildContainer();

        $container->openCycle();
        $container->resolve(Resolution::for(DisposableCycleClass::class));
        $container->resolve(Resolution::for(DisposableCycleClass::class));
        $container->closeCycle();

        $this->assertSame([DisposableCycleClass::class], DisposalLog::$entries);
    }

    /**
     * - A binding's disposal callback is used instead of dispose().
     */
    #[Test]
    public function bindingCallbackIsUsedInsteadOfDispose(): void
    {
        $container = $this->buildContainer(
            new Binding(
                DisposableCycleClass::class,
                lifetime: Lifetime::Cycle,
                disposer: static function (DisposableCycleClass $instance): void {
                    DisposalLog::$entries[] = 'callback';
                },
            ),
        );

        $container->openCycle();
        $container->resolve(Resolution::for(DisposableCycleClass::class));
        $container->closeCycle();

        $this->assertSame(['callback'], DisposalLog::$entries);
    }

    /**
     * - Every disposal runs when one throws, the cycle still closes, and the disposal
     *   exception carries every failure.
     */
    #[Test]
    public function everyDisposalRunsWhenOneThrows(): void
    {
        $container = $this->buildContainer(
            new Binding(
                PerCycleClass::class,
                lifetime: Lifetime::Cycle,
                disposer: static function (): void {
                    throw new RuntimeException('Callback failed');
                },
            ),
        );

        $container->openCycle();
        $container->resolve(Resolution::for(ThrowingDisposableCycleClass::class));
        $instance = $container->resolve(Resolution::for(DisposableCycleClass::class));
        $container->resolve(Resolution::for(PerCycleClass::class));

        try {
            $container->closeCycle();
            $this->fail('Closing the cycle should have thrown.');
        } catch (DisposalException $e) {
            $this->assertSame(
                ['Callback failed', 'Disposal failed'],
                array_map(static fn ($failure) => $failure->getMessage(), $e->failures),
            );
            $this->assertSame($e->failures[0], $e->getPrevious());
        }

        $this->assertSame([DisposableCycleClass::class], DisposalLog::$entries);
        $this->assertFalse($container->inCycle());

        // The cycle cache was still replaced, so the next cycle resolves its own.
        $container->openCycle();

        $this->assertNotSame($instance, $container->resolve(Resolution::for(DisposableCycleClass::class)));
    }

    // -------------------------------------------------------------------------
    // Providers
    // -------------------------------------------------------------------------

    /**
     * - A provider resolves against whichever cycle is open when get() is called, so
     *   it returns the current cycle's instance across two cycles.
     */
    #[Test]
    public function providerReturnsTheCurrentCyclesInstanceAcrossTwoCycles(): void
    {
        $container = $this->buildContainerWithProviderResolver();
        $consumer  = $container->resolve(Resolution::for(ClassWithProvider::class));

        $container->openCycle();
        $first      = $consumer->provider->get();
        $firstAgain = $consumer->provider->get();
        $container->closeCycle();

        $container->openCycle();
        $second = $consumer->provider->get();
        $container->closeCycle();

        $this->assertInstanceOf(PerCycleClass::class, $first);
        $this->assertSame($first, $firstAgain);
        $this->assertNotSame($first, $second);
    }

    /**
     * - A provided class that is neither bound nor constructible fails when the
     *   provider is built, not on the first call to get().
     */
    #[Test]
    public function unprovidableClassFailsWhenTheProviderIsBuilt(): void
    {
        $container = $this->buildContainerWithProviderResolver();

        try {
            $container->resolve(Resolution::for(ClassWithUnprovidableProvider::class));
            $this->fail('Building the provider should have thrown.');
        } catch (DependencyResolutionException $e) {
            $this->assertInstanceOf(DependencyResolutionException::class, $e->getPrevious());
            $this->assertStringStartsWith('Cannot provide', $e->getPrevious()->getMessage());
        }
    }

    /**
     * - A provided abstract class with no binding exists but cannot be constructed, so
     *   it fails when the provider is built.
     */
    #[Test]
    public function abstractProvidedClassFailsWhenTheProviderIsBuilt(): void
    {
        $this->assertProviderFailsWhenBuilt(ClassWithAbstractProvider::class);
    }

    /**
     * - A provided class that does not exist fails when the provider is built.
     */
    #[Test]
    public function missingProvidedClassFailsWhenTheProviderIsBuilt(): void
    {
        $this->assertProviderFailsWhenBuilt(ClassWithMissingProvider::class);
    }

    /**
     * @param class-string $class
     */
    private function assertProviderFailsWhenBuilt(string $class): void
    {
        $container = $this->buildContainerWithProviderResolver();

        try {
            $container->resolve(Resolution::for($class));
            $this->fail('Building the provider should have thrown.');
        } catch (DependencyResolutionException $e) {
            $this->assertInstanceOf(DependencyResolutionException::class, $e->getPrevious());
            $this->assertStringStartsWith('Cannot provide', $e->getPrevious()->getMessage());
        }
    }

    private function buildContainer(Binding ...$bindings): Container
    {
        return $this->buildContainerWithResolvers([], ...$bindings);
    }

    private function buildContainerWithProviderResolver(Binding ...$bindings): Container
    {
        return $this->buildContainerWithResolvers([Provide::class => ProviderResolver::class], ...$bindings);
    }

    /**
     * @param array<class-string<\Engine\Container\Contracts\Resolvable>, class-string<\Engine\Container\Contracts\Resolver<*>>> $resolvers
     */
    private function buildContainerWithResolvers(array $resolvers, Binding ...$bindings): Container
    {
        $map = [];
        foreach ($bindings as $binding) {
            $map[$binding->abstract] = $binding;
        }

        return new Container(
            new ResolverCatalogue($resolvers, GenericResolver::class),
            new BindingCatalogue($map, [], []),
        );
    }
}
