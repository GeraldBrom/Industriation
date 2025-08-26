<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Auth\Domain\ValueObjects;

use App\Domain\Auth\Domain\ValueObjects\UserRole;
use InvalidArgumentException;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    public function test_создание_валидных_ролей()
    {
        $admin = new UserRole(UserRole::ADMIN);
        $manager = new UserRole(UserRole::MANAGER);
        $customer = new UserRole(UserRole::CUSTOMER);

        $this->assertEquals(UserRole::ADMIN, $admin->getValue());
        $this->assertEquals(UserRole::MANAGER, $manager->getValue());
        $this->assertEquals(UserRole::CUSTOMER, $customer->getValue());
    }

    public function test_статичные_конструкторы()
    {
        $admin = UserRole::admin();
        $manager = UserRole::manager();
        $customer = UserRole::customer();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($manager->isManager());
        $this->assertTrue($customer->isCustomer());
    }

    public function test_некорректная_роль_вызывает_исключение()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Недопустимая роль: invalid');

        new UserRole('invalid');
    }

    public function test_проверка_ролей()
    {
        $admin = UserRole::admin();
        $manager = UserRole::manager();
        $customer = UserRole::customer();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isManager());
        $this->assertFalse($admin->isCustomer());

        $this->assertFalse($manager->isAdmin());
        $this->assertTrue($manager->isManager());
        $this->assertFalse($manager->isCustomer());

        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->isManager());
        $this->assertTrue($customer->isCustomer());
    }

    public function test_проверка_разрешений()
    {
        $admin = UserRole::admin();
        $manager = UserRole::manager();
        $customer = UserRole::customer();

        // Admin имеет все разрешения
        $this->assertTrue($admin->hasPermission('read'));
        $this->assertTrue($admin->hasPermission('write'));
        $this->assertTrue($admin->hasPermission('delete'));

        // Manager имеет ограниченные разрешения
        $this->assertTrue($manager->hasPermission('read'));
        $this->assertTrue($manager->hasPermission('write'));
        $this->assertTrue($manager->hasPermission('manage_products'));
        $this->assertFalse($manager->hasPermission('delete'));

        // Customer имеет минимальные разрешения
        $this->assertTrue($customer->hasPermission('read'));
        $this->assertTrue($customer->hasPermission('profile'));
        $this->assertFalse($customer->hasPermission('write'));
        $this->assertFalse($customer->hasPermission('delete'));
    }

    public function test_equals_сравнивает_роли()
    {
        $admin1 = UserRole::admin();
        $admin2 = UserRole::admin();
        $customer = UserRole::customer();

        $this->assertTrue($admin1->equals($admin2));
        $this->assertFalse($admin1->equals($customer));
    }

    public function test_to_string_возвращает_значение()
    {
        $admin = UserRole::admin();

        $this->assertEquals(UserRole::ADMIN, (string) $admin);
    }
}
