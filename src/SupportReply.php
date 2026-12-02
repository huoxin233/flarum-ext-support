<?php

namespace LinkRobins\Support;

use Flarum\Database\AbstractModel;
use Flarum\Formatter\Formatter;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string $content
 * @property string|null $parsed_content
 * @property bool $is_internal_note
 * @property \Carbon\Carbon|null $edited_at
 * @property int|null $edited_by_user_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 * @property-read SupportTicket|null $ticket
 * @property-read User|null $user
 * @property-read User|null $editedBy
 */
class SupportReply extends AbstractModel
{
    use SoftDeletes;

    protected $table = 'linkrobins_support_replies';

    public $timestamps = true;

    protected static ?Formatter $formatter = null;

    // ticket_id and user_id are set by the controller. is_internal_note
    // is set from the request after permission check (only staff can mark a
    // reply internal). deleted_at, edited_at, edited_by_user_id are handled
    // by the moderation endpoints, not mass assignment.
    protected $fillable = [
        'content',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_internal_note' => 'boolean',
        'edited_at'        => 'datetime',
    ];

    /** @var list<string> */
    protected $dates = [
        'deleted_at',
        'edited_at',
    ];

    public static function setFormatter(Formatter $formatter): void
    {
        static::$formatter = $formatter;
    }

    public static function getFormatter(): ?Formatter
    {
        return static::$formatter;
    }

    public function getContentAttribute(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return static::$formatter ? static::$formatter->unparse($value, $this) : $value;
    }

    public function getParsedContentAttribute(): ?string
    {
        return $this->attributes['content'] ?? null;
    }

    public function setContentAttribute(?string $value, ?User $actor = null): void
    {
        if ($value === null || $value === '') {
            $this->attributes['content'] = null;
            return;
        }

        $this->attributes['content'] = static::$formatter
            ? static::$formatter->parse($value, $this, $actor ?? $this->user)
            : $value;
    }

    public function setParsedContentAttribute(?string $value): void
    {
        $this->attributes['content'] = $value;
    }

    public function formatContent(?ServerRequestInterface $request = null): string
    {
        $parsed = $this->attributes['content'] ?? null;
        if ($parsed === null || $parsed === '' || ! static::$formatter) {
            return '';
        }

        return static::$formatter->render($parsed, $this, $request);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function editedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by_user_id');
    }
}
