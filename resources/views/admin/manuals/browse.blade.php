@extends('admin.layout.plantilla')

@section('banner')
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
        <div>
            <h2 class="text-white pb-2 fw-bold">Manuales de Usuario</h2>
            <h5 class="text-white op-7 mb-2">Guías operativas oficiales de la plataforma</h5>
        </div>
        @if (auth()->user()?->isAdmin())
            <div class="ml-md-auto py-2 py-md-0">
                <a href="{{ route('manuales.index') }}" class="btn btn-light">
                    <i class="fas fa-cog mr-1"></i> Gestionar Manuales
                </a>
            </div>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="page-inner mt--5">
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.manuals.browse') }}" class="row align-items-center">
                    @if ($selectedCategory !== '')
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    @endif
                    <div class="col-md-9 mb-2 mb-md-0">
                        <div class="input-group">
                            <input type="text" name="q" class="form-control" value="{{ $search }}"
                                placeholder="Buscar manual por título, tema o descripción...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search mr-1"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 text-md-right">
                        @if ($search !== '' || $selectedCategory !== '')
                            <a href="{{ route('admin.manuals.browse') }}" class="btn btn-outline-secondary btn-block">
                                Limpiar filtros
                            </a>
                        @endif
                    </div>
                </form>

                @if ($categories->isNotEmpty())
                    <div class="mt-3 d-flex flex-wrap align-items-center">
                        <a href="{{ route('admin.manuals.browse', array_filter(['q' => $search])) }}"
                           class="btn btn-sm mr-2 mb-2 {{ $selectedCategory === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
                            Todos
                        </a>
                        @foreach ($categories as $category)
                            <a href="{{ route('admin.manuals.browse', array_filter(['q' => $search, 'category' => $category])) }}"
                               class="btn btn-sm mr-2 mb-2 {{ $selectedCategory === $category ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $category }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($manuals->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-book-open text-muted" style="font-size: 2.5rem;"></i>
                    <h4 class="mt-3 mb-1">No hay manuales disponibles</h4>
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
            <div class="row">
                @foreach ($manuals as $manual)
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge badge-primary">
                                        {{ $manual->category ?: 'General' }}
                                    </span>
                                    <small class="text-muted">
                                        <i class="fas fa-file-pdf text-danger mr-1"></i>{{ $manual->formattedSize() }}
                                    </small>
                                </div>
                                <h4 class="card-title mb-2">{{ $manual->title }}</h4>
                                <p class="text-muted flex-grow-1" style="text-transform: none;">
                                    {{ $manual->description ?: 'Manual operativo en formato PDF para consulta y descarga.' }}
                                </p>
                                <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                    <a href="{{ route('manuals.view', $manual) }}" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye mr-1"></i> Ver PDF
                                    </a>
                                    <a href="{{ route('manuals.download', $manual) }}"
                                       class="btn btn-sm btn-primary">
                                        <i class="fas fa-download mr-1"></i> Descargar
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
