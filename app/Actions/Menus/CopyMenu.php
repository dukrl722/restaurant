<?php

declare(strict_types = 1);

namespace App\Actions\Menus;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use Carbon\CarbonImmutable;
use Carbon\Constants\UnitValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CopyMenu
{
    public function handle(CarbonImmutable $source, CarbonImmutable $target, bool $wholeWeek): int
    {
        if ($wholeWeek) {
            $source = $source->startOfWeek(UnitValue::MONDAY);
            $target = $target->startOfWeek(UnitValue::MONDAY);
        }

        if ($source->equalTo($target)) {
            $this->fail($wholeWeek ? __('Choose a week other than the current one.') : __('Choose a day other than the current one.'));
        }

        return DB::transaction(function () use ($source, $target, $wholeWeek): int {
            MealSetting::query()->orderBy('id')->lockForUpdate()->get();

            $lastDay     = $wholeWeek ? 6 : 0;
            $sourceRange = [$source->toDateString(), $source->addDays($lastDay)->toDateString()];
            $targetRange = [$target->toDateString(), $target->addDays($lastDay)->toDateString()];
            $dishes      = Dish::query()->whereBetween('date', $sourceRange)->orderBy('position')->orderBy('id')->get()->groupBy($this->menuKey(...));

            if ($dishes->isEmpty()) {
                $this->fail($wholeWeek ? __('That week has no menu.') : __('That day has no menu.'));
            }

            $filled = Dish::query()->whereBetween('date', $targetRange)->get()->groupBy($this->menuKey(...));
            $closed = DB::table('closed_days')->whereBetween('date', $targetRange)->pluck('date');
            $copied = 0;

            foreach (range(0, $lastDay) as $offset) {
                $day = $target->addDays($offset);

                if ($day->isBefore(CarbonImmutable::today()) || $closed->contains($day->toDateString())) {
                    continue;
                }

                foreach (Meal::cases() as $meal) {
                    $menu = $dishes->get($source->addDays($offset)->toDateString() . $meal->value);

                    if (!$menu || $filled->has($day->toDateString() . $meal->value)) {
                        continue;
                    }

                    foreach ($menu as $dish) {
                        Dish::query()->create([...$dish->only('meal', 'name', 'description', 'position'), 'date' => $day->toDateString()]);
                    }

                    $copied++;
                }
            }

            if ($copied === 0) {
                $this->fail(__('Nothing was copied: the target meals already have dishes or the days are closed.'));
            }

            return $copied;
        });
    }

    private function menuKey(Dish $dish): string
    {
        return $dish->date->toDateString() . $dish->meal->value;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['from' => $message]);
    }
}
