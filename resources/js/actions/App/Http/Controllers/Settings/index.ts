import ProfileController from './ProfileController'
import LanguagePreferenceController from './LanguagePreferenceController'
import SecurityController from './SecurityController'
import HiddenNavigationController from './HiddenNavigationController'

const Settings = {
    ProfileController: Object.assign(ProfileController, ProfileController),
    LanguagePreferenceController: Object.assign(LanguagePreferenceController, LanguagePreferenceController),
    SecurityController: Object.assign(SecurityController, SecurityController),
    HiddenNavigationController: Object.assign(HiddenNavigationController, HiddenNavigationController),
}

export default Settings