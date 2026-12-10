import SignupController from './SignupController'
import LoginOtpController from './LoginOtpController'
import GoogleAuthController from './GoogleAuthController'
import MobileLinkController from './MobileLinkController'

const Auth = {
    SignupController: Object.assign(SignupController, SignupController),
    LoginOtpController: Object.assign(LoginOtpController, LoginOtpController),
    GoogleAuthController: Object.assign(GoogleAuthController, GoogleAuthController),
    MobileLinkController: Object.assign(MobileLinkController, MobileLinkController),
}

export default Auth