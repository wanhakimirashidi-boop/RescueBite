{{-- Shows the first, last, and nearby page numbers for a paginated list. --}}
@for ($pageNumber = 1; $pageNumber <= $records->lastPage(); $pageNumber++)
    @if ($records->lastPage() <= 7 || $pageNumber === 1 || $pageNumber === $records->lastPage() || ($pageNumber >= $records->currentPage() - 1 && $pageNumber <= $records->currentPage() + 1) || ($records->currentPage() <= 4 && $pageNumber <= 4) || ($records->currentPage() >= $records->lastPage() - 3 && $pageNumber >= $records->lastPage() - 3))
        @if ($pageNumber === $records->currentPage())
            <span class="{{ $pageClass }} {{ $currentClass }}" aria-current="page">{{ $pageNumber }}</span>
        @else
            <a class="{{ $pageClass }}" href="{{ $records->url($pageNumber) }}">{{ $pageNumber }}</a>
        @endif
    @elseif ($pageNumber === 2 || $pageNumber === $records->lastPage() - 1)
        <span aria-hidden="true">&hellip;</span>
    @endif
@endfor
