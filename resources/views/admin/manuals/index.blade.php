@extends('admin.layout.plantilla')

@section('banner')
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
        <div>
            <h2 class="text-white pb-2 fw-bold">Manuales</h2>
            <h5 class="text-white op-7 mb-2">Gestión de manuales PDF para usuario final</h5>
        </div>
        <div class="ml-md-auto py-2 py-md-0">
            <a href="{{ route('manuals.public.index') }}" class="btn btn-light mr-2" target="_blank">Ver vista usuario</a>
            <a href="{{ route('manuales.create') }}" class="btn btn-primary">Nuevo manual</a>
        </div>
    </div>
@endsection

@section('contenido')
    <div class="page-inner mt--5">
        <div class="card">
            <div class="card-body table-responsive">
                <form method="GET" action="{{ route('manuales.index') }}" class="mb-3">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" value="{{ request('q') }}"
                            placeholder="Buscar por título o categoría...">
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="submit">Buscar</button>
                        </div>
                    </div>
                </form>

                <table class="table table-head-bg-primary">
                    <thead>
                        <tr>
                            <th>Orden</th>
                            <th>Título</th>
                            <th>Categoría</th>
                            <th>Archivo</th>
                            <th>Peso</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($manuals as $manual)
                            <tr>
                                <td>{{ $manual->sort_order }}</td>
                                <td>
                                    <strong>{{ $manual->title }}</strong>
                                    @if ($manual->description)
                                        <div class="small text-muted text-truncate" style="max-width: 280px;">
                                            {{ $manual->description }}
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $manual->category ?: 'General' }}</td>
                                <td>{{ $manual->original_filename }}</td>
                                <td>{{ $manual->formattedSize() }}</td>
                                <td>
                                    <span class="badge {{ $manual->is_active ? 'badge-success' : 'badge-secondary' }}">
                                        {{ $manual->is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('manuals.view', $manual) }}" class="btn btn-sm btn-info"
                                        target="_blank">Ver PDF</a>
                                    @include('admin.partials.actions', [
                                        'edit' => route('manuales.edit', $manual),
                                        'destroy' => route('manuales.destroy', $manual),
                                        'forceDelete' => route('manuales.forceDelete', $manual),
                                        'active' => $manual->is_active,
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">No hay manuales registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                {{ $manuals->links() }}
            </div>
        </div>
    </div>
@endsection
