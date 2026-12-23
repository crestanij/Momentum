import UserController from './UserController'
import LoginLogController from './LoginLogController'
import LegacyImportController from './LegacyImportController'
import AboutController from './AboutController'
const Admin = {
    UserController: Object.assign(UserController, UserController),
LoginLogController: Object.assign(LoginLogController, LoginLogController),
LegacyImportController: Object.assign(LegacyImportController, LegacyImportController),
AboutController: Object.assign(AboutController, AboutController),
}

export default Admin