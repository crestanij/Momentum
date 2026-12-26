import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
export const store = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/programs/{program}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
store.url = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { program: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { program: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    program: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        program: typeof args.program === 'object'
                ? args.program.id
                : args.program,
                }

    return store.definition.url
            .replace('{program}', parsedArgs.program.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
store.post = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
    const storeForm = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
        storeForm.post = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
export const update = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/program-items/{programItem}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
update.url = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { programItem: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { programItem: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    programItem: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        programItem: typeof args.programItem === 'object'
                ? args.programItem.id
                : args.programItem,
                }

    return update.definition.url
            .replace('{programItem}', parsedArgs.programItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
update.patch = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
    const updateForm = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
        updateForm.patch = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\ProgramController::applyProgression
 * @see app/Http/Controllers/ProgramController.php:199
 * @route '/program-items/{programItem}/apply-progression'
 */
export const applyProgression = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyProgression.url(args, options),
    method: 'post',
})

applyProgression.definition = {
    methods: ["post"],
    url: '/program-items/{programItem}/apply-progression',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::applyProgression
 * @see app/Http/Controllers/ProgramController.php:199
 * @route '/program-items/{programItem}/apply-progression'
 */
applyProgression.url = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { programItem: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { programItem: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    programItem: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        programItem: typeof args.programItem === 'object'
                ? args.programItem.id
                : args.programItem,
                }

    return applyProgression.definition.url
            .replace('{programItem}', parsedArgs.programItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::applyProgression
 * @see app/Http/Controllers/ProgramController.php:199
 * @route '/program-items/{programItem}/apply-progression'
 */
applyProgression.post = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyProgression.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::applyProgression
 * @see app/Http/Controllers/ProgramController.php:199
 * @route '/program-items/{programItem}/apply-progression'
 */
    const applyProgressionForm = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: applyProgression.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::applyProgression
 * @see app/Http/Controllers/ProgramController.php:199
 * @route '/program-items/{programItem}/apply-progression'
 */
        applyProgressionForm.post = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: applyProgression.url(args, options),
            method: 'post',
        })
    
    applyProgression.form = applyProgressionForm
/**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
export const destroy = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/program-items/{programItem}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
destroy.url = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { programItem: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { programItem: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    programItem: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        programItem: typeof args.programItem === 'object'
                ? args.programItem.id
                : args.programItem,
                }

    return destroy.definition.url
            .replace('{programItem}', parsedArgs.programItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
destroy.delete = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
    const destroyForm = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
        destroyForm.delete = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const programItems = {
    store: Object.assign(store, store),
update: Object.assign(update, update),
applyProgression: Object.assign(applyProgression, applyProgression),
destroy: Object.assign(destroy, destroy),
}

export default programItems