<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

enum ExampleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

test('a plain string column round-trips through a native backed enum cast, no DB enum type required', function () {
    Schema::create('enum_convention_test_models', function ($table) {
        $table->id();
        $table->string('status');
        $table->timestamps();
    });

    $model = new class extends Model
    {
        protected $table = 'enum_convention_test_models';

        protected $guarded = [];

        protected $casts = [
            'status' => ExampleStatus::class,
        ];
    };

    $model->status = ExampleStatus::Published;
    $model->save();

    expect(Schema::getColumnType('enum_convention_test_models', 'status'))->toBe('varchar')
        ->and($model->fresh()->status)->toBe(ExampleStatus::Published)
        ->and($model->getAttributes()['status'])->toBe('published');

    Schema::drop('enum_convention_test_models');
});
