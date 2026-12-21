import TodayController from './TodayController'
import TimerController from './TimerController'
import ExerciseController from './ExerciseController'
import ProgramController from './ProgramController'
import WorkoutLogController from './WorkoutLogController'
import StatsController from './StatsController'
import HistoryController from './HistoryController'
import InsightsController from './InsightsController'
import DataTransferController from './DataTransferController'
import Admin from './Admin'
import Settings from './Settings'
import Auth from './Auth'
const Controllers = {
    TodayController: Object.assign(TodayController, TodayController),
TimerController: Object.assign(TimerController, TimerController),
ExerciseController: Object.assign(ExerciseController, ExerciseController),
ProgramController: Object.assign(ProgramController, ProgramController),
WorkoutLogController: Object.assign(WorkoutLogController, WorkoutLogController),
StatsController: Object.assign(StatsController, StatsController),
HistoryController: Object.assign(HistoryController, HistoryController),
InsightsController: Object.assign(InsightsController, InsightsController),
DataTransferController: Object.assign(DataTransferController, DataTransferController),
Admin: Object.assign(Admin, Admin),
Settings: Object.assign(Settings, Settings),
Auth: Object.assign(Auth, Auth),
}

export default Controllers