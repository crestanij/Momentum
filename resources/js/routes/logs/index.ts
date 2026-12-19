import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\WorkoutLogController::store
 * @see app/Http/Controllers/WorkoutLogController.php:15
 * @route '/logs'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/logs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\WorkoutLogController::store
 * @see app/Http/Controllers/WorkoutLogController.php:15
 * @route '/logs'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\WorkoutLogController::store
 * @see app/Http/Controllers/WorkoutLogController.php:15
 * @route '/logs'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\WorkoutLogController::store
 * @see app/Http/Controllers/WorkoutLogController.php:15
 * @route '/logs'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\WorkoutLogController::store
 * @see app/Http/Controllers/WorkoutLogController.php:15
 * @route '/logs'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\WorkoutLogController::update
 * @see app/Http/Controllers/WorkoutLogController.php:104
 * @route '/logs/{workoutLog}'
 */
export const update = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/logs/{workoutLog}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\WorkoutLogController::update
 * @see app/Http/Controllers/WorkoutLogController.php:104
 * @route '/logs/{workoutLog}'
 */
update.url = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workoutLog: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { workoutLog: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    workoutLog: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        workoutLog: typeof args.workoutLog === 'object'
                ? args.workoutLog.id
                : args.workoutLog,
                }

    return update.definition.url
            .replace('{workoutLog}', parsedArgs.workoutLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\WorkoutLogController::update
 * @see app/Http/Controllers/WorkoutLogController.php:104
 * @route '/logs/{workoutLog}'
 */
update.patch = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\WorkoutLogController::update
 * @see app/Http/Controllers/WorkoutLogController.php:104
 * @route '/logs/{workoutLog}'
 */
    const updateForm = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\WorkoutLogController::update
 * @see app/Http/Controllers/WorkoutLogController.php:104
 * @route '/logs/{workoutLog}'
 */
        updateForm.patch = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\WorkoutLogController::destroy
 * @see app/Http/Controllers/WorkoutLogController.php:142
 * @route '/logs/{workoutLog}'
 */
export const destroy = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/logs/{workoutLog}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\WorkoutLogController::destroy
 * @see app/Http/Controllers/WorkoutLogController.php:142
 * @route '/logs/{workoutLog}'
 */
destroy.url = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workoutLog: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { workoutLog: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    workoutLog: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        workoutLog: typeof args.workoutLog === 'object'
                ? args.workoutLog.id
                : args.workoutLog,
                }

    return destroy.definition.url
            .replace('{workoutLog}', parsedArgs.workoutLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\WorkoutLogController::destroy
 * @see app/Http/Controllers/WorkoutLogController.php:142
 * @route '/logs/{workoutLog}'
 */
destroy.delete = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\WorkoutLogController::destroy
 * @see app/Http/Controllers/WorkoutLogController.php:142
 * @route '/logs/{workoutLog}'
 */
    const destroyForm = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\WorkoutLogController::destroy
 * @see app/Http/Controllers/WorkoutLogController.php:142
 * @route '/logs/{workoutLog}'
 */
        destroyForm.delete = (args: { workoutLog: number | { id: number } } | [workoutLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const logs = {
    store: Object.assign(store, store),
update: Object.assign(update, update),
destroy: Object.assign(destroy, destroy),
}

export default logs