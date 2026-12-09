@extends('site.layouts.app')

@section('title', 'Manuales | Cauchos Alfa')

@section('content')
<div class="container" style="margin-top: 120px; min-height: 70vh;">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="font-weight-bold mb-1"><i class="bi bi-journal-text text-danger mr-2"></i>Manuales de Usuario</h2>
            <p class="text-muted mb-0">Guías oficiales de uso de la plataforma disponibles exclusivamente para usuarios autenticados.</p>
        </div>
        @if (auth()->user()?->isAdmin())
            <div class="mt-3 mt-md-0">
                <a href="{{ route('manuales.index') }}" class="btn btn-outline-dark">
                    <i class="bi bi-gear"></i> Gestionar Manuales
                </a>
            </div>
        @endif
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('manuals.public.index') }}" class="row align-items-center">
                @if ($selectedCategory !== '')
                    <input type="hidden" name="category" value="{{ $selectedCategory }}">
                @endif
                <div class="col-md-9 mb-2 mb-md-0">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" value="{{ $search }}"
                            placeholder="Buscar manual por título, tema o descripción...">
                        <div class="input-group-append">
                            <button class="btn btn-dark" type="submit">
                                <i class="bi bi-search"></i> Buscar
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 text-md-right">
                    @if ($search !== '' || $selectedCategory !== '')
                        <a href="{{ route('manuals.public.index') }}" class="btn btn-outline-secondary btn-block">
                            Limpiar filtros
                        </a>
                    @endif
                </div>
            </form>

            @if ($categories->isNotEmpty())
                <div class="mt-3 d-flex flex-wrap align-items-center">
                    <a href="{{ route('manuals.public.index', array_filter(['q' => $search])) }}"
                       class="btn btn-sm mr-2 mb-2 {{ $selectedCategory === '' ? 'btn-red' : 'btn-outline-secondary' }}">
                        Todos
                    </a>
                    @foreach ($categories as $category)
                        <a href="{{ route('manuals.public.index', array_filter(['q' => $search, 'category' => $category])) }}"
                           class="btn btn-sm mr-2 mb-2 {{ $selectedCategory === $category ? 'btn-red' : 'btn-outline-secondary' }}">
                            {{ $category }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($manuals->isEmpty())
        <div class="card shadow-sm border-0 mb-5">
            <div class="card-body text-center py-5">
                <i class="bi bi-journal-x text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 mb-1">No hay manuales disponibles</h5>
                <p class="text-muted mb-0">
                    @if ($search !== '' || $selectedCategory !== '')
                        No se encontraron manuales que coincidan con los filtros aplicados.
                    @else
                        Aún no se han publicado manuales para usuario final.
                    @endif
                </p>
            </div>
        </div>
    @else
        <div class="row mb-5">
            @foreach ($manuals as $manual)
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge badge-danger px-2 py-1">
                                    {{ $manual->category ?: 'General' }}
                                </span>
                                <small class="text-muted">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i> {{ $manual->formattedSize() }}
                                </small>
                            </div>
                            <h5 class="card-title font-weight-bold mb-2">{{ $manual->title }}</h5>
                            <p class="card-text text-muted flex-grow-1">
                                {{ $manual->description ?: 'Manual operativo en formato PDF para consulta y descarga.' }}
                            </p>
                            <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                <a href="{{ route('manuals.view', $manual) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-dark">
                                    <i class="bi bi-eye"></i> Ver PDF
                                </a>
                                <a href="{{ route('manuals.download', $manual) }}"
                                   class="btn btn-sm btn-red">
                                    <i class="bi bi-download"></i> Descargar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
