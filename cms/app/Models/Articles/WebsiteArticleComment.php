<?php

namespace App\Models\Articles;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class WebsiteArticleComment extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(WebsiteArticle::class, 'article_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canBeDeleted(): bool
    {
        // The author can always remove their own comment; admins (or anyone granted the
        // delete_article_comments permission) can remove any user's comment.
        return $this->user_id === Auth::id()
            || hasPermission('delete_article_comments')
            || (Auth::check() && Auth::user()->isAdmin());
    }
}
