@extends('admin.layout.plantilla')

@section('banner')
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
        <div>
            <h2 class="text-white pb-2 fw-bold">{{ $manual->exists ? 'Editar Manual' : 'Nuevo Manual' }}</h2>
            <h5 class="text-white op-7 mb-2">Los archivos PDF se almacenan de forma privada y solo son accesibles con sesión iniciada</h5>
        </div>
    </div>
@endsection

@section('contenido')
    <div class="page-inner mt--5">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-body">
                    <form action="{{ $manual->exists ? route('manuales.update', $manual) : route('manuales.store') }}"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($manual->exists)
                            @method('PUT')
                        @endif

                        <div class="row">
                            <div class="form-group col-md-6">
                                <label>Título <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control"
                                    value="{{ old('title', $manual->title) }}" required maxlength="255">
                            </div>

                            <div class="form-group col-md-4">
                                <label>Categoría</label>
                                <input type="text" name="category" class="form-control"
                                    value="{{ old('category', $manual->category) }}"
                                    placeholder="Ej. General, Pedidos, Despachos, Administración" maxlength="100">
                            </div>

                            <div class="form-group col-md-2">
                                <label>Orden</label>
                                <input type="number" name="sort_order" class="form-control"
                                    value="{{ old('sort_order', $manual->sort_order ?? 0) }}" min="0">
                            </div>

                            <div class="form-group col-md-12">
                                <label>Descripción</label>
                                <textarea name="description" class="form-control" rows="3" maxlength="2000"
                                    placeholder="Breve resumen del contenido del manual para el usuario final...">{{ old('description', $manual->description) }}</textarea>
                            </div>

                            <div class="form-group col-md-12">
                                <label>Archivo PDF {!! $manual->exists ? '(opcional, deja vacío para conservar el actual)' : '<span class="text-danger">*</span>' !!}</label>
                                <input type="file" name="file" class="form-control" accept="application/pdf"
                                    {{ $manual->exists ? '' : 'required' }}>
                                <small class="form-text text-muted">Formato permitido: PDF. Tamaño máximo: 20 MB.</small>
                                @if ($manual->exists && $manual->original_filename)
                                    <div class="mt-2">
                                        <span class="text-muted">Archivo actual:</span>
                                        <a href="{{ route('manuals.view', $manual) }}" target="_blank" class="ml-1">
                                            {{ $manual->original_filename }} ({{ $manual->formattedSize() }})
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="form-group col-md-12">
                                <label class="mb-0">
                                    <input type="checkbox" name="is_active" value="1"
                                        {{ old('is_active', $manual->is_active ?? true) ? 'checked' : '' }}>
                                    Activo (visible para usuarios logueados)
                                </label>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Guardar</button>
                            <a href="{{ route('manuales.index') }}" class="btn btn-secondary ml-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
