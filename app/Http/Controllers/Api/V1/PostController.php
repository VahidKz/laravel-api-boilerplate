<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\PostStoreRequest;
use App\Http\Requests\Post\PostUpdateRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Services\PostCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PostController extends Controller
{
    public function __construct(private readonly PostCacheService $postCacheService)
    {
        $this->authorizeResource(Post::class, 'post');
        $this->middleware('role:admin,editor')->only(['store', 'update', 'destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('roles');

        $filters = [
            'status' => (string) $request->query('status', ''),
            'search' => trim((string) $request->query('search', '')),
            'per_page' => min(max((int) $request->query('per_page', 15), 1), 50),
            'page' => max((int) $request->query('page', 1), 1),
        ];

        $payload = $this->postCacheService->rememberList($user, $filters, function () use ($filters, $user) {
            $query = Post::query()
                ->with(['author.roles'])
                ->orderByDesc('created_at');

            $this->applyVisibility($query, $user);
            $this->applyFilters($query, $filters);

            $paginator = $query->paginate($filters['per_page'], ['*'], 'page', $filters['page']);

            return [
                'items' => PostResource::collection($paginator->getCollection())->resolve(),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        });

        return $this->successResponse($payload, 'Posts retrieved successfully.');
    }

    public function store(PostStoreRequest $request): JsonResponse
    {
        $post = Post::query()->create([
            ...$request->validated(),
            'author_id' => $request->user()->id,
        ]);

        $post->load(['author.roles']);
        $this->postCacheService->bust();

        return $this->successResponse(
            (new PostResource($post))->resolve(),
            'Post created successfully.',
            Response::HTTP_CREATED
        );
    }

    public function show(Post $post): JsonResponse
    {
        $post->load(['author.roles']);

        return $this->successResponse(
            (new PostResource($post))->resolve(),
            'Post retrieved successfully.'
        );
    }

    public function update(PostUpdateRequest $request, Post $post): JsonResponse
    {
        $post->fill($request->validated())->save();
        $post->load(['author.roles']);
        $this->postCacheService->bust();

        return $this->successResponse(
            (new PostResource($post))->resolve(),
            'Post updated successfully.'
        );
    }

    public function destroy(Post $post): JsonResponse
    {
        $post->delete();
        $this->postCacheService->bust();

        return $this->successResponse(null, 'Post deleted successfully.');
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if ($user->hasRole('admin')) {
            return;
        }

        if ($user->hasRole('editor')) {
            $query->where(function (Builder $builder) use ($user) {
                $builder
                    ->where('status', Post::STATUS_PUBLISHED)
                    ->orWhere('author_id', $user->id);
            });

            return;
        }

        $query->where('status', Post::STATUS_PUBLISHED);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['search'] !== '') {
            $needle = '%'.mb_strtolower($filters['search']).'%';

            $query->where(function (Builder $builder) use ($needle) {
                $builder
                    ->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(body) LIKE ?', [$needle]);
            });
        }
    }
}

