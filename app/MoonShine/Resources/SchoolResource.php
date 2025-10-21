<?php

namespace App\MoonShine\Resources;

use App\Models\School;
use MoonShine\Resources\ModelResource;
use MoonShine\Fields\ID;
use MoonShine\Fields\Text;
use MoonShine\Fields\Enum;
use MoonShine\Fields\Number;
use MoonShine\Fields\Textarea;
use MoonShine\Fields\Decimal;
use MoonShine\Fields\BelongsTo;
use MoonShine\Fields\Email;
use MoonShine\Fields\Url;
use MoonShine\Fields\FieldGroup;
use MoonShine\Fields\DateTime;

class SchoolResource extends ModelResource
{
    public static string $model = School::class;
    public static string $title = 'School';

    public function fields(): array
    {
        return [
            ID::make()->sortable(),
            FieldGroup::make('🏫 School Identity', [
                Text::make('School No', 'school_no')->required(),
                Text::make('Census No', 'school_census_no'),
                Text::make('School Name (English)', 'school_name_en')->required(),
                Text::make('School Name (Tamil)', 'school_name_ta'),
                Text::make('School Name (Sinhala)', 'school_name_si'),
                Enum::make('School Type', 'school_type')->options(['1AB', '1C', 'type21', 'type2'])->required(),
                Enum::make('School Category', 'school_category')->options(['national', 'province', 'private', 'semigovernment'])->required(),
            ]),
            FieldGroup::make('📍 Contact & Location', [
                Text::make('Division', 'division'),
                Text::make('Zone', 'zone'),
                Text::make('District', 'district'),
                Text::make('Province', 'province'),
                Textarea::make('Full Address', 'address'),
                Text::make('Phone Number', 'phone'),
                Email::make('Email Address', 'email'),
                Url::make('Website', 'website'),
                Number::make('Established Year', 'established_year'),
                Decimal::make('Latitude', 'geo_lat')->decimals(8),
                Decimal::make('Longitude', 'geo_lng')->decimals(8),
                Url::make('Google Map Link', 'school_map_url'),
            ]),
            FieldGroup::make('🧭 Administrative & Audit', [
                BelongsTo::make('Created By', 'created_by')->nullable(),
                BelongsTo::make('Updated By', 'updated_by')->nullable(),
                DateTime::make('Created Date', 'created_at')->hideOnForm(),
                DateTime::make('Updated Date', 'updated_at')->hideOnForm(),
                DateTime::make('Deleted Date (if soft-deleted)', 'deleted_at')->hideOnForm(),
            ]),
        ];
    }
}
