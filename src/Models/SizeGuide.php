<?php

namespace FriendsOfBotble\ProductSizeGuide\Models;

use Botble\Base\Casts\SafeContent;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SizeGuide extends BaseModel
{
    protected $table = 'fob_product_size_guides';

    protected $fillable = [
        'name',
        'description',
        'image',
        'table_headers',
        'table_rows',
        'status',
        'order',
    ];

    protected $casts = [
        'status' => BaseStatusEnum::class,
        'table_headers' => 'array',
        'table_rows' => 'array',
        'order' => 'integer',
        'name' => SafeContent::class,
    ];

    /**
     * Themes print the description as HTML. SafeContent would decode the entities again.
     */
    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? BaseHelper::clean($value) : $value,
            set: fn (?string $value) => $value ? BaseHelper::clean($value) : $value,
        );
    }

    public function relations(): HasMany
    {
        return $this->hasMany(SizeGuideRelation::class, 'size_guide_id');
    }
}
