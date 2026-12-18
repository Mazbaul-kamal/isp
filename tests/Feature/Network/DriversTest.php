<?php

use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Drivers\RadiusDriver;
use App\Modules\Network\Exceptions\NetworkException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function radiusDatabase(): void
{
    config(['database.connections.radius' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('radius');

    foreach (['radcheck', 'radreply', 'radgroupreply'] as $table) {
        Schema::connection('radius')->create($table, function (Blueprint $t) use ($table) {
            $t->id();
            $t->string($table === 'radgroupreply' ? 'groupname' : 'username');
            $t->string('attribute');
            $t->string('op', 2)->default(':=');
            $t->string('value');
        });
    }

    Schema::connection('radius')->create('radusergroup', function (Blueprint $t) {
        $t->string('username');
        $t->string('groupname');
        $t->integer('priority')->default(1);
    });

    Schema::connection('radius')->create('radacct', function (Blueprint $t) {
        $t->id('radacctid');
        $t->string('username');
        $t->string('nasipaddress')->nullable();
        $t->string('framedipaddress')->nullable();
        $t->string('callingstationid')->nullable();
        $t->integer('acctsessiontime')->nullable();
        $t->dateTime('acctstoptime')->nullable();
    });
}

it('keeps fake router state like a real router', function () {
    $driver = new FakeDriver('test-router');
    $driver->upsertAccount(new NetworkAccount('rahim', 'secret', '10Mbps'));

    $driver->disableAccount(new NetworkAccount('rahim', 'secret', '10Mbps'), 'expired');
    expect($driver->account('rahim')->profile)->toBe('expired');

    $driver->enableAccount(new NetworkAccount('rahim', 'secret', '10Mbps'));
    expect($driver->account('rahim')->profile)->toBe('10Mbps')
        ->and($driver->account('rahim')->disabled)->toBeFalse()
        ->and($driver->accounts())->toHaveCount(1);

    $driver->upsertAccount(new NetworkAccount('rahim.new', 'secret', '20Mbps'), 'rahim');
    expect($driver->account('rahim'))->toBeNull()->and($driver->account('rahim.new'))->not->toBeNull();

    $driver->removeAccount('rahim.new');
    expect($driver->accounts())->toBe([]);
});

it('writes subscribers to the FreeRADIUS tables', function () {
    radiusDatabase();
    $db = DB::connection('radius');
    $db->table('radgroupreply')->insert([
        ['groupname' => '10Mbps', 'attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => '10M/10M'],
        ['groupname' => '10Mbps', 'attribute' => 'Framed-Pool', 'op' => ':=', 'value' => 'pppoe-pool'],
    ]);
    $driver = new RadiusDriver('radius', '103.1.1.1');

    $driver->upsertAccount(new NetworkAccount('rahim', 'secret', '10Mbps', remoteAddress: '10.0.0.9'));
    expect($db->table('radcheck')->where('username', 'rahim')->value('value'))->toBe('secret')
        ->and($db->table('radusergroup')->where('username', 'rahim')->value('groupname'))->toBe('10Mbps')
        ->and($db->table('radreply')->where('username', 'rahim')->value('value'))->toBe('10.0.0.9');

    $driver->disableAccount(new NetworkAccount('rahim'));
    expect($driver->accounts()[0]->disabled)->toBeTrue();

    $driver->enableAccount(new NetworkAccount('rahim', profile: '10Mbps'));
    expect($driver->accounts()[0]->disabled)->toBeFalse();

    expect($driver->profiles())->toBe(['10Mbps'])
        ->and($driver->ipPools())->toBe(['pppoe-pool' => 'pppoe-pool'])
        ->and($driver->info()->identity)->toBe('103.1.1.1');

    $db->table('radacct')->insert(['username' => 'rahim', 'nasipaddress' => '103.1.1.1', 'framedipaddress' => '10.0.0.9', 'acctsessiontime' => 3600]);
    expect($driver->activeSessions()[0]->uptime)->toBe('01:00:00');

    $driver->removeAccount('rahim');
    expect($db->table('radcheck')->count())->toBe(0);
});

it('wraps RADIUS database errors in a NetworkException', function () {
    config(['database.connections.radius' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('radius');

    (new RadiusDriver)->profiles();
})->throws(NetworkException::class);
