import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/exercises',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ExerciseController::index
 * @see app/Http/Controllers/ExerciseController.php:18
 * @route '/exercises'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/exercises/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
    const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: exportMethod.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
        exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportMethod.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ExerciseController::exportMethod
 * @see app/Http/Controllers/ExerciseController.php:115
 * @route '/exercises/export'
 */
        exportMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportMethod.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    exportMethod.form = exportMethodForm
/**
* @see \App\Http\Controllers\ExerciseController::previewImport
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
export const previewImport = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: previewImport.url(options),
    method: 'post',
})

previewImport.definition = {
    methods: ["post"],
    url: '/exercises/import/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ExerciseController::previewImport
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
previewImport.url = (options?: RouteQueryOptions) => {
    return previewImport.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::previewImport
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
previewImport.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: previewImport.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ExerciseController::previewImport
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
    const previewImportForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: previewImport.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::previewImport
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
        previewImportForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: previewImport.url(options),
            method: 'post',
        })
    
    previewImport.form = previewImportForm
/**
* @see \App\Http\Controllers\ExerciseController::importMethod
 * @see app/Http/Controllers/ExerciseController.php:150
 * @route '/exercises/import'
 */
export const importMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/exercises/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ExerciseController::importMethod
 * @see app/Http/Controllers/ExerciseController.php:150
 * @route '/exercises/import'
 */
importMethod.url = (options?: RouteQueryOptions) => {
    return importMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::importMethod
 * @see app/Http/Controllers/ExerciseController.php:150
 * @route '/exercises/import'
 */
importMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ExerciseController::importMethod
 * @see app/Http/Controllers/ExerciseController.php:150
 * @route '/exercises/import'
 */
    const importMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: importMethod.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::importMethod
 * @see app/Http/Controllers/ExerciseController.php:150
 * @route '/exercises/import'
 */
        importMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: importMethod.url(options),
            method: 'post',
        })
    
    importMethod.form = importMethodForm
/**
* @see \App\Http\Controllers\ExerciseController::store
 * @see app/Http/Controllers/ExerciseController.php:47
 * @route '/exercises'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/exercises',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ExerciseController::store
 * @see app/Http/Controllers/ExerciseController.php:47
 * @route '/exercises'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::store
 * @see app/Http/Controllers/ExerciseController.php:47
 * @route '/exercises'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ExerciseController::store
 * @see app/Http/Controllers/ExerciseController.php:47
 * @route '/exercises'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::store
 * @see app/Http/Controllers/ExerciseController.php:47
 * @route '/exercises'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ExerciseController::update
 * @see app/Http/Controllers/ExerciseController.php:75
 * @route '/exercises/{exercise}'
 */
export const update = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/exercises/{exercise}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ExerciseController::update
 * @see app/Http/Controllers/ExerciseController.php:75
 * @route '/exercises/{exercise}'
 */
update.url = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { exercise: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { exercise: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    exercise: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        exercise: typeof args.exercise === 'object'
                ? args.exercise.id
                : args.exercise,
                }

    return update.definition.url
            .replace('{exercise}', parsedArgs.exercise.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::update
 * @see app/Http/Controllers/ExerciseController.php:75
 * @route '/exercises/{exercise}'
 */
update.patch = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\ExerciseController::update
 * @see app/Http/Controllers/ExerciseController.php:75
 * @route '/exercises/{exercise}'
 */
    const updateForm = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::update
 * @see app/Http/Controllers/ExerciseController.php:75
 * @route '/exercises/{exercise}'
 */
        updateForm.patch = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
/**
* @see \App\Http\Controllers\ExerciseController::destroy
 * @see app/Http/Controllers/ExerciseController.php:106
 * @route '/exercises/{exercise}'
 */
export const destroy = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/exercises/{exercise}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ExerciseController::destroy
 * @see app/Http/Controllers/ExerciseController.php:106
 * @route '/exercises/{exercise}'
 */
destroy.url = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { exercise: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { exercise: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    exercise: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        exercise: typeof args.exercise === 'object'
                ? args.exercise.id
                : args.exercise,
                }

    return destroy.definition.url
            .replace('{exercise}', parsedArgs.exercise.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::destroy
 * @see app/Http/Controllers/ExerciseController.php:106
 * @route '/exercises/{exercise}'
 */
destroy.delete = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ExerciseController::destroy
 * @see app/Http/Controllers/ExerciseController.php:106
 * @route '/exercises/{exercise}'
 */
    const destroyForm = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::destroy
 * @see app/Http/Controllers/ExerciseController.php:106
 * @route '/exercises/{exercise}'
 */
        destroyForm.delete = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const ExerciseController = { index, exportMethod, previewImport, importMethod, store, update, destroy, export: exportMethod, import: importMethod }

export default ExerciseController