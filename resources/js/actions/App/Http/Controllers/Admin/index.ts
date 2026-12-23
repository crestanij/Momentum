import UserController from './UserController'
import LegacyImportController from './LegacyImportController'
const Admin = {
    UserController: Object.assign(UserController, UserController),
LegacyImportController: Object.assign(LegacyImportController, LegacyImportController),
}

export default Admin