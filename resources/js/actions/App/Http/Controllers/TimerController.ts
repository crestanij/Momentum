import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
const TimerController = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TimerController.url(args, options),
    method: 'get',
})

TimerController.definition = {
    methods: ["get","head"],
    url: '/timer/{exercise}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
TimerController.url = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return TimerController.definition.url
            .replace('{exercise}', parsedArgs.exercise.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
TimerController.get = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TimerController.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
TimerController.head = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TimerController.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
    const TimerControllerForm = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: TimerController.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
        TimerControllerForm.get = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TimerController.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\TimerController::__invoke
 * @see app/Http/Controllers/TimerController.php:16
 * @route '/timer/{exercise}'
 */
        TimerControllerForm.head = (args: { exercise: number | { id: number } } | [exercise: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TimerController.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    TimerController.form = TimerControllerForm
export default TimerController