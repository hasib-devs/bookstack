<?php

namespace BookStack\Entities\Queries;

use BookStack\Entities\Models\Bookshelf;
use BookStack\Exceptions\NotFoundException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * @implements ProvidesEntityQueries<Bookshelf>
 */
class BookshelfQueries implements ProvidesEntityQueries
{
    protected static array $listAttributes = [
        'id', 'slug', 'name', 'description',
        'created_at', 'updated_at', 'image_id', 'owned_by',
    ];

    /**
     * @return Builder<Bookshelf>
     */
    public function start(): Builder
    {
        return Bookshelf::query();
    }

    public function findVisibleById(int $id): ?Bookshelf
    {
        return $this->start()->scopes('visible')->find($id);
    }

    public function findVisibleByIdOrFail(int $id): Bookshelf
    {
        $shelf = $this->findVisibleById($id);

        if (is_null($shelf)) {
            throw new NotFoundException(trans('errors.bookshelf_not_found'));
        }

        return $shelf;
    }

    public function findVisibleBySlugOrFail(string $slug): Bookshelf
    {
        /** @var ?Bookshelf $shelf */
        $shelf = $this->start()
            ->scopes('visible')
            ->where('slug', '=', $slug)
            ->first();

        if ($shelf === null) {
            throw new NotFoundException(trans('errors.bookshelf_not_found'));
        }

        return $shelf;
    }

    public function visibleForList(): Builder
    {
        return $this->start()->scopes('visible')->select(static::$listAttributes);
    }

    public function visibleForContent(): Builder
    {
        return $this->start()->scopes('visible');
    }

    public function visibleForListWithCover(): Builder
    {
        return $this->visibleForList()->with('cover');
    }

    public function recentlyViewedForCurrentUser(): Builder
    {
        $userId = user()->id;

        $userViewSub = DB::table('views')
            ->select([
                'viewable_id',
                'viewable_type',
                DB::raw('MAX(updated_at) as last_viewed_at'),
            ])
            ->where('user_id', '=', $userId)
            ->groupBy('viewable_id', 'viewable_type');

        return $this->visibleForList()
            ->leftJoinSub($userViewSub, 'user_views', function (JoinClause $join) {
                $join->on('entities.id', '=', 'user_views.viewable_id')
                    ->on('entities.type', '=', 'user_views.viewable_type');
            })
            ->addSelect(DB::raw('user_views.last_viewed_at as last_viewed_at'))
            ->whereNotNull('user_views.last_viewed_at')
            ->orderByDesc('user_views.last_viewed_at');
    }

    public function popularForList(): Builder
    {
        $viewCountSub = DB::table('views')
            ->select([
                'viewable_id',
                'viewable_type',
                DB::raw('SUM(views) as view_count'),
            ])
            ->groupBy('viewable_id', 'viewable_type');

        return $this->visibleForList()
            ->leftJoinSub($viewCountSub, 'entity_views', function (JoinClause $join) {
                $join->on('entities.id', '=', 'entity_views.viewable_id')
                    ->on('entities.type', '=', 'entity_views.viewable_type');
            })
            ->addSelect(DB::raw('COALESCE(entity_views.view_count, 0) as view_count'))
            ->where('entity_views.view_count', '>', 0)
            ->orderByDesc('entity_views.view_count');
    }
}
