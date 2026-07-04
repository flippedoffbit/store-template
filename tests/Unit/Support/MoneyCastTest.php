<?php

use App\Support\Money;
use App\Support\MoneyCast;
use Illuminate\Database\Eloquent\Model;

function moneyCastTestModel(): Model
{
    return new class extends Model
    {
        protected $table = 'money_cast_test_models';

        protected $guarded = [];

        protected $casts = [
            'amount_paise' => MoneyCast::class,
        ];
    };
}

test('getting a stored integer returns a Money instance', function () {
    $model = moneyCastTestModel();
    $model->setRawAttributes(['amount_paise' => 4599]);

    expect($model->amount_paise)->toBeInstanceOf(Money::class)
        ->and($model->amount_paise->paise())->toBe(4599);
});

test('setting a Money instance stores paise as an integer', function () {
    $model = moneyCastTestModel();
    $model->amount_paise = Money::ofPaise(-250);

    expect($model->getAttributes()['amount_paise'])->toBe(-250);
});

test('setting a raw integer is accepted', function () {
    $model = moneyCastTestModel();
    $model->amount_paise = 100;

    expect($model->getAttributes()['amount_paise'])->toBe(100);
});

test('null passes through both directions', function () {
    $model = moneyCastTestModel();
    $model->amount_paise = null;

    expect($model->getAttributes()['amount_paise'])->toBeNull();

    $model->setRawAttributes(['amount_paise' => null]);
    expect($model->amount_paise)->toBeNull();
});

test('setting a non-Money, non-integer value throws', function () {
    $model = moneyCastTestModel();
    $model->amount_paise = '45.99';
})->throws(InvalidArgumentException::class);
