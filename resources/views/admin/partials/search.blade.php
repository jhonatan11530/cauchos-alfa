<div class="page-inner mt--5 mb-0 pt-3 pb-0"><div class="card"><div class="card-body py-3">
    <form method="GET" action="{{ url()->current() }}">
        <div class="row align-items-center w-100">
            @php
                $hasExtraProductFilters = isset($availabilityOptions) || !empty($showStatusFilter);
            @endphp
            <div class="{{ $hasExtraProductFilters ? 'col-md-3 mb-2 mb-md-0' : (isset($categories) ? 'col-md-5 mb-2 mb-md-0' : 'col-md-8') }}">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control w-100" placeholder="Buscar...">
            </div>
            @isset($categories)
                <div class="{{ $hasExtraProductFilters ? 'col-md-2 mb-2 mb-md-0' : 'col-md-4 mb-2 mb-md-0' }}">
                    <select name="category_id" class="form-control w-100" onchange="this.form.submit()">
                        <option value="">Todas las categorías</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endisset
            @isset($availabilityOptions)
                <div class="col-md-2 mb-2 mb-md-0">
                    <select name="availability" class="form-control w-100" onchange="this.form.submit()">
                        <option value="">Todas las disponibilidades</option>
                        @foreach ($availabilityOptions as $option)
                            <option value="{{ $option }}" @selected(request('availability') === $option)>
                                {{ ucfirst($option) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endisset
            @if (!empty($showStatusFilter))
                <div class="col-md-2 mb-2 mb-md-0">
                    <select name="is_active" class="form-control w-100" onchange="this.form.submit()">
                        <option value="">Todos los estados</option>
                        <option value="1" @selected(request('is_active') === '1')>Activo</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactivo</option>
                    </select>
                </div>
            @endif
            <div class="{{ $hasExtraProductFilters ? 'col-md-3' : (isset($categories) ? 'col-md-3' : 'col-md-4') }}">
                <button class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                <a href="{{ url()->current() }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </div>
    </form>
</div></div></div>