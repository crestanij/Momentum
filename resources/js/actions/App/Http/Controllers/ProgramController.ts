import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/programs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\ProgramController::index
 * @see app/Http/Controllers/ProgramController.php:18
 * @route '/programs'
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
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:80
 * @route '/programs'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/programs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:80
 * @route '/programs'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:80
 * @route '/programs'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:80
 * @route '/programs'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::store
 * @see app/Http/Controllers/ProgramController.php:80
 * @route '/programs'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:98
 * @route '/programs/{program}'
 */
export const update = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/programs/{program}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:98
 * @route '/programs/{program}'
 */
update.url = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{program}', parsedArgs.program.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:98
 * @route '/programs/{program}'
 */
update.patch = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\ProgramController::update
 * @see app/Http/Controllers/ProgramController.php:98
 * @route '/programs/{program}'
 */
    const updateForm = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
 * @see app/Http/Controllers/ProgramController.php:98
 * @route '/programs/{program}'
 */
        updateForm.patch = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:117
 * @route '/programs/{program}'
 */
export const destroy = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/programs/{program}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:117
 * @route '/programs/{program}'
 */
destroy.url = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{program}', parsedArgs.program.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:117
 * @route '/programs/{program}'
 */
destroy.delete = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ProgramController::destroy
 * @see app/Http/Controllers/ProgramController.php:117
 * @route '/programs/{program}'
 */
    const destroyForm = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
 * @see app/Http/Controllers/ProgramController.php:117
 * @route '/programs/{program}'
 */
        destroyForm.delete = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
/**
* @see \App\Http\Controllers\ProgramController::toggleDeload
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
export const toggleDeload = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleDeload.url(options),
    method: 'post',
})

toggleDeload.definition = {
    methods: ["post"],
    url: '/programs/deload/toggle',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::toggleDeload
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
toggleDeload.url = (options?: RouteQueryOptions) => {
    return toggleDeload.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::toggleDeload
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
toggleDeload.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleDeload.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::toggleDeload
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
    const toggleDeloadForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: toggleDeload.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::toggleDeload
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
        toggleDeloadForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: toggleDeload.url(options),
            method: 'post',
        })
    
    toggleDeload.form = toggleDeloadForm
/**
* @see \App\Http\Controllers\ProgramController::storeItem
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
export const storeItem = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeItem.url(args, options),
    method: 'post',
})

storeItem.definition = {
    methods: ["post"],
    url: '/programs/{program}/items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::storeItem
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
storeItem.url = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return storeItem.definition.url
            .replace('{program}', parsedArgs.program.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::storeItem
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
storeItem.post = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeItem.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::storeItem
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
    const storeItemForm = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: storeItem.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::storeItem
 * @see app/Http/Controllers/ProgramController.php:126
 * @route '/programs/{program}/items'
 */
        storeItemForm.post = (args: { program: number | { id: number } } | [program: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: storeItem.url(args, options),
            method: 'post',
        })
    
    storeItem.form = storeItemForm
/**
* @see \App\Http\Controllers\ProgramController::updateItem
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
export const updateItem = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateItem.url(args, options),
    method: 'patch',
})

updateItem.definition = {
    methods: ["patch"],
    url: '/program-items/{programItem}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\ProgramController::updateItem
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
updateItem.url = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return updateItem.definition.url
            .replace('{programItem}', parsedArgs.programItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::updateItem
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
updateItem.patch = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateItem.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\ProgramController::updateItem
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
    const updateItemForm = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: updateItem.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::updateItem
 * @see app/Http/Controllers/ProgramController.php:141
 * @route '/program-items/{programItem}'
 */
        updateItemForm.patch = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: updateItem.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    updateItem.form = updateItemForm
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
* @see \App\Http\Controllers\ProgramController::destroyItem
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
export const destroyItem = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyItem.url(args, options),
    method: 'delete',
})

destroyItem.definition = {
    methods: ["delete"],
    url: '/program-items/{programItem}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ProgramController::destroyItem
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
destroyItem.url = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroyItem.definition.url
            .replace('{programItem}', parsedArgs.programItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::destroyItem
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
destroyItem.delete = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyItem.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\ProgramController::destroyItem
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
    const destroyItemForm = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroyItem.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::destroyItem
 * @see app/Http/Controllers/ProgramController.php:155
 * @route '/program-items/{programItem}'
 */
        destroyItemForm.delete = (args: { programItem: number | { id: number } } | [programItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroyItem.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroyItem.form = destroyItemForm
const ProgramController = { index, store, update, destroy, toggleDeload, storeItem, updateItem, applyProgression, destroyItem }

export default ProgramController