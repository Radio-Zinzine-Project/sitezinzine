# Utilisateurs, authentification et autorisations

[Accueil](../README.md) · [Cartographie](../files.md)

## Navigation par workflow

Les liens des composants et les règles détaillées se trouvent dans les sections ci-dessous ; [files.md](../files.md) donne une fiche par fichier, les routes exactes et les méthodes de tests. Les workflows de comptes n’ont pas de contrôleur Stimulus métier dédié identifié. Revalidation au 4 novembre 2026 des attributs, branches PHP et gardes Twig ; les nouveaux tests JS de grille n’élargissent pas la couverture des droits serveur.

| Fonctionnalité → route / action | Services → persistance | Formulaire → Twig | Tests à ouvrir |
| --- | --- | --- | --- |
| Inscription → `app_register`, RegistrationController::register() | UserPasswordHasherInterface + EmailVerifier → EntityManager → User | RegistrationFormType → `registration/register.html.twig`, `confirmation_email.html.twig` | RegistrationControllerTest, RegistrationControllerActionTest, RegistrationWorkflowTest |
| Vérification → `app_verify_email`, verifyUserEmail() | UserRepository → EmailVerifier::handleEmailConfirmation() → User | Aucun FormType → redirection login, flash | RegistrationControllerTest, RegistrationWorkflowTest, EmailVerifierTest |
| Renvoi → `app_resend_verification_email`, resendVerificationEmail() | RateLimiterFactoryInterface → UserRepository → EmailVerifier | Formulaire HTML/CSRF → `registration/resend_verification_email.html.twig` | RegistrationControllerTest : compte inconnu/vérifié, CSRF, limiteur |
| Connexion → `app_login`, SecurityController::login() | Firewall form_login → provider User/username → UserChecker ; AuthenticationUtils pour affichage | Formulaire HTML → `security/login.html.twig` | AuthenticationTest, RegistrationWorkflowTest, UserCheckerTest |
| Approbation → `admin.user.approve`, UserController::approve() | EntityManager → User vérifié, puis approved | Formulaire HTML/CSRF → `admin/user/index.html.twig` | UserControllerTest, AdminUserWorkflowTest |
| Désactivation → `admin.user.delete`, UserController::delete() | User::deactivate() → flush ; refus de connexion par UserChecker | Formulaire HTML/CSRF → `admin/user/index.html.twig` | UserControllerTest, UserTest, UserCheckerTest, AdminUserWorkflowTest |
| Rôles → `admin.user.edit`, UserController::edit() | Gardes serveur + EntityManager → User.roles | UserRolesType → `admin/user/edit.html.twig` | UserControllerTest, UserRolesTypeTest, AdminUserWorkflowTest |
| Pseudo / email → `app_profile_edit`, ProfileController::edit() | User courant ; pseudo mappé ; pendingEmail + EmailVerifier si changement | ProfileType → `admin/profile/edit.html.twig`, `confirm_new_email.html.twig` | ProfileControllerTest, ProfileTypeTest, ProfileWorkflowTest |
| Confirmation nouvelle adresse → `app_profile_verify_new_email`, verifyNewEmail() | Authentification complète → EmailVerifier → User.email/pendingEmail | Aucun FormType → profil après confirmation | ProfileControllerTest, ProfileWorkflowTest |
| Mot de passe connecté → `app_profile_change_password`, changePassword() | UserPasswordHasherInterface → User.password → flush | ChangePasswordType → `admin/profile/change_password.html.twig` | ChangePasswordTypeTest, ProfileControllerTest, ProfileWorkflowTest |
| Mot de passe oublié → `app_forgot_password_request`, ResetPasswordController::request() | UserRepository + MailerInterface + EntityManager → PasswordResetToken | ForgotPasswordRequestType → `security/forgot_password_request.html.twig`, `reset_password_email.html.twig` | ResetPasswordControllerTest, ResetPasswordWorkflowTest |
| Consommer le lien → `app_reset_password`, reset() | Repository Doctrine générique du token + hasher → User, retrait PasswordResetToken | ResetPasswordType → `security/reset_password.html.twig` | ResetPasswordControllerTest, ResetPasswordWorkflowTest, PasswordResetTokenTest |

Les tests d’entité/formulaire vérifient leurs contraintes locales, les tests Controller peuvent appeler directement les actions, les Workflow utilisent KernelBrowser. Aucun de ces noms ne suffit à revendiquer une couverture de navigateur exécutant le JavaScript.

## Configuration et acteurs

[sitezinzine/config/packages/security.yaml](../../../sitezinzine/config/packages/security.yaml) définit le provider `User` par **username**, le formulaire de connexion, le CSRF de connexion, la déconnexion avec invalidation de session, le contrôle des comptes et la redirection d’accès refusé. `^/admin` exige `ROLE_USER`. Les attributs `IsGranted` des contrôleurs ajoutent leurs conditions.

Hiérarchie effective : `ROLE_SUPER_ADMIN` hérite de `ROLE_ADMIN`, qui hérite de `ROLE_EDITOR`, qui hérite de `ROLE_USER`. Le super-admin reçoit aussi `ROLE_ALLOWED_TO_SWITCH` ; `switch_user` est activé. Plusieurs attributs IsGranted sont cumulatifs, pas des alternatives.

| Fichier | Rôle |
| --- | --- |
| [sitezinzine/src/Entity/User.php](../../../sitezinzine/src/Entity/User.php) | Compte, hash, rôles, email/pendingEmail, états verified/approved, désactivation deletedAt et relations éditoriales. |
| [sitezinzine/src/Repository/UserRepository.php](../../../sitezinzine/src/Repository/UserRepository.php) | Accès Doctrine et mise à niveau du hash. |
| [sitezinzine/src/Security/UserChecker.php](../../../sitezinzine/src/Security/UserChecker.php) | Refuse successivement compte désactivé, email non vérifié puis compte non approuvé. |
| [sitezinzine/src/Security/EmailVerifier.php](../../../sitezinzine/src/Security/EmailVerifier.php) | Signature, validation et envoi des confirmations email. |
| [sitezinzine/src/Security/AccessDeniedHandler.php](../../../sitezinzine/src/Security/AccessDeniedHandler.php) | Stocke le rôle requis en session puis redirige vers access_denied. |
| [sitezinzine/src/Controller/SecurityController.php](../../../sitezinzine/src/Controller/SecurityController.php) | Pages login/access denied et route logout interceptée par Symfony. |
| [sitezinzine/src/Controller/RegistrationController.php](../../../sitezinzine/src/Controller/RegistrationController.php) | Inscription et confirmation du compte. |
| [sitezinzine/src/Controller/Admin/UserController.php](../../../sitezinzine/src/Controller/Admin/UserController.php) | Rôles, approbation et désactivation logique de comptes. |
| [sitezinzine/src/Controller/Admin/ProfileController.php](../../../sitezinzine/src/Controller/Admin/ProfileController.php) | Pseudo, changement d’email avec confirmation et changement de mot de passe connecté. |
| [sitezinzine/src/Controller/ResetPasswordController.php](../../../sitezinzine/src/Controller/ResetPasswordController.php) et [PasswordResetToken.php](../../../sitezinzine/src/Entity/PasswordResetToken.php) | Demande, expiration et consommation du jeton de nouveau mot de passe. |

## Inscription et première connexion

1. [RegistrationFormType.php](../../../sitezinzine/src/Form/RegistrationFormType.php) valide les données ; le contrôleur hash le mot de passe et persiste `isVerified=false`, `isApproved=false`.
2. EmailVerifier envoie le lien signé. La réponse redirige vers login, **sans connexion automatique**.
3. Un lien valide fait passer `isVerified` à true ; il ne valide pas administrativement le compte.
4. Un administrateur utilise `POST /admin/user/{id}/approve` avec CSRF ; le contrôleur exige déjà un email vérifié.
5. UserChecker laisse entrer seulement le compte non désactivé, vérifié **et** approuvé. La connexion réussie cible le tableau de bord administratif. `User::getRoles()` ajoute toujours ROLE_USER et ajoute ROLE_VERIFIED si l’email est vérifié ; ce dernier ne remplace pas l’approbation.

Le comportement actuel diffère des anciennes descriptions d’inscription immédiate. La migration structurante de septembre est expliquée dans [infrastructure-tests.md](infrastructure-tests.md).

Routes publiques : `GET|POST /register` (`app_register`), `GET /verify/email` (`app_verify_email`). La vérification cherche le compte par `id` du lien sans exiger une session connectée ; identifiant absent/inconnu : 404 ; signature refusée : flash puis login. La durée des signatures est de **24 heures** dans [verify_email.yaml](../../../sitezinzine/config/packages/verify_email.yaml).

`GET|POST /verify/email/resend` (`app_resend_verification_email`) affiche [resend_verification_email.html.twig](../../../sitezinzine/templates/registration/resend_verification_email.html.twig). Le POST utilise `username` et le CSRF `resend-verification-email`, puis le limiteur `emailVerificationResendLimiter` : **3 demandes par fenêtre glissante de 15 minutes**, clé IP + nom en minuscules, configuré dans [framework.yaml](../../../sitezinzine/config/packages/framework.yaml). Un utilisateur existant non vérifié avec une adresse reçoit le lien ; compte inconnu ou déjà vérifié : même réponse neutre, sans envoi. Ce limiteur est celui du renvoi, pas un contrôle ajouté à tous les parcours de compte. Le formulaire est HTML dans Twig, sans FormType dédié.

## Administration des rôles et profil

[UserRolesType.php](../../../sitezinzine/src/Form/UserRolesType.php) reçoit `can_manage_super_admin`. UserController conserve les protections côté serveur : un admin ne peut pas attribuer ou retirer arbitrairement le rôle super-admin ; le super-admin éditant son propre compte conserve ce rôle. `DELETE /admin/user/{id}` (`admin.user.delete`) exige `ROLE_SUPER_ADMIN` et le CSRF `delete-user-{id}`, puis appelle `User::deactivate()` : `deletedAt` est renseigné une seule fois, le compte et ses associations sont conservés. `reactivate()` existe sur l’entité, mais aucune route de réactivation de compte n’est identifiée. Le repository ne filtre pas globalement les comptes désactivés.

[ProfileType.php](../../../sitezinzine/src/Form/ProfileType.php) fournit pseudo et nouvel email non mappé sur `/admin/profil` (`app_profile_edit`, ROLE_USER). ProfileController conserve la nouvelle adresse en `pendingEmail` **sans remettre la vérification à false** : l’adresse actuelle reste utilisable. Une adresse identique à l’actuelle ou déjà en attente ne provoque pas de nouvel envoi. Le lien cible `/profil/verify-email` (`app_profile_verify_new_email`), sous ROLE_USER et `IS_AUTHENTICATED_FULLY`, avec la signature de l’adresse exacte en attente. Sans adresse en attente : 404. Après confirmation, `email` est remplacé, `pendingEmail` effacé et `isVerified=true`. Le template dédié est [confirm_new_email.html.twig](../../../sitezinzine/templates/admin/profile/confirm_new_email.html.twig). EmailVerifier impose l’expéditeur `Radio Zinzine <noreply@radiozinzine.com>` ; il ne donne pas l’approbation administrative.

[ChangePasswordType.php](../../../sitezinzine/src/Form/ChangePasswordType.php) et [change_password.html.twig](../../../sitezinzine/templates/admin/profile/change_password.html.twig) servent `GET|POST /admin/profil/password` (`app_profile_change_password`). Mot de passe actuel obligatoire et vérifié par le hasher ; nouveau mot de passe répété, de 6 à 4096 caractères ; CSRF `change_password`. Une soumission valide remplace le hash et redirige vers le profil sans déconnexion explicite.

[ForgotPasswordRequestType.php](../../../sitezinzine/src/Form/ForgotPasswordRequestType.php) et [ResetPasswordType.php](../../../sitezinzine/src/Form/ResetPasswordType.php) servent `/reset-password` (`app_forgot_password_request`) et `/reset-password/{token}` (`app_reset_password`). Une demande valide donne la même réponse que l’adresse existe ou non. Pour un compte trouvé, les anciens jetons sont supprimés avant création d’un token `bin2hex(random_bytes(32))`, valable **une heure**. Le message [reset_password_email.html.twig](../../../sitezinzine/templates/security/reset_password_email.html.twig) reçoit une URL absolue ; expéditeur `noreply@radiozinzine.com`. Un jeton expiré retrouvé est supprimé ; absent/expiré redirige vers la demande. Après validation et comparaison explicite des mots de passe, le hash est changé et le jeton consommé. Le token n’a pas de repository applicatif dédié : le contrôleur utilise le repository Doctrine générique.

## Autorisations métier réellement visibles

| Zone/action | Contrôle observé |
| --- | --- |
| Grille, règles, slots et consultation des groupes | ROLE_ADMIN sur GrilleController, GridDraftController, PendingRebroadcastController, ProgrammationRuleController, ProgrammationRuleSlotController et GridDiffusionGroupController. |
| Annonces/événements admin | ROLE_EDITOR. |
| CRUD direct Diffusion, Theme, Editeur | ROLE_ADMIN et ROLE_SUPER_ADMIN cumulés. |
| Utilisateurs : liste/édition/approbation | ROLE_ADMIN ; désactivation ROLE_SUPER_ADMIN. |
| Émission : édition/complétion | ROLE_USER global puis administrateur/super-admin ou titulaire dans l’action. |
| Émission : suppression | ROLE_USER global ; ROLE_ADMIN ou utilisateur associé à `emission.users` contrôlé dans delete(), puis CSRF. Voir [emissions.md](emissions.md#autorisations-métier). |
| Catégorie : création | ROLE_ADMIN. |
| Catégorie : édition/suppression | Administrateur/super-admin ou titulaire ; CSRF pour supprimer. |
| Images configurables du site | [SiteImageController.php](../../../sitezinzine/src/Controller/Admin/SiteImageController.php) : protection globale ROLE_USER de /admin, aucun IsGranted supplémentaire ; menu navbar sous ROLE_ADMIN. Pas de test dédié de cette différence de droits identifié. |
| Pages et images annuelles | Protection globale /admin ; aucun IsGranted supplémentaire dans les classes actuelles. |

Sources métier : [EmissionController.php](../../../sitezinzine/src/Controller/Admin/EmissionController.php), [CategorieController.php](../../../sitezinzine/src/Controller/Admin/CategorieController.php), [PageController.php](../../../sitezinzine/src/Controller/Admin/PageController.php), [CategorieTagImageController.php](../../../sitezinzine/src/Controller/Admin/CategorieTagImageController.php). Aucun Voter applicatif dédié identifié. Le masquage d’un bouton dans Twig ne constitue pas une autorisation de l’endpoint. Ce tableau constate le code, sans le corriger.

## Vérification du périmètre comptes et droits

Relecture du 4 novembre 2026 : security.yaml, contrôleurs, UserChecker, EmailVerifier, formulaires et conditions Twig, puis assertions des parcours HTTP. Aucun changement de comportement n’est apporté.

| Workflow | Couverture réellement présente / niveau |
| --- | --- |
| Inscription / confirmation / approbation | `tests/Functional/RegistrationWorkflowTest.php` : compte en attente sans connexion, signatures valide/invalide, vérifié sans approuvé refusé ; `tests/Functional/AdminUserWorkflowTest.php` : bouton d’approbation et POST/CSRF, refus si non vérifié. Form/Entity et tests directs RegistrationController/EmailVerifier complètent les contraintes et appels. |
| Login / logout / compte désactivé | `tests/Functional/AuthenticationTest.php` : formulaire, credentials, redirections, session/logout et refus deleted/unverified/unapproved ; `tests/Security/UserCheckerTest.php` : ordre des refus isolé. |
| Renvoi de confirmation | `tests/Controller/RegistrationControllerTest.php` : appel direct de l’action, réponse neutre, CSRF et limiteur ; aucune suite de parcours HTTP dédiée au renvoi identifiée. |
| Profil | `tests/Functional/ProfileWorkflowTest.php::testUserCanRequestAndConfirmNewEmailAddress()` : ancienne adresse conservée, pendingEmail, signature et remplacement ; tests directs ProfileController et ProfileType complètent pseudo/email. Aucun scénario HTTP dédié au seul changement de pseudo identifié. |
| Mot de passe connecté | ProfileWorkflowTest : changement et session conservée ; mot de passe actuel erroné refusé. ChangePasswordType et ProfileController : contraintes et appels. |
| Mot de passe oublié | `tests/Functional/ResetPasswordWorkflowTest.php::testUserCanRequestAndUsePasswordResetLink()` : demande et utilisation ; ResetPasswordControllerTest : réponse neutre, jeton absent/expiré et consommation ; tests du formulaire et PasswordResetToken pour contraintes locales. |
| Administration / rôles | AdminUserWorkflowTest : accès admin/refus user, désactivation super-admin, CSRF et refus d’approbation non vérifiée ; choix super-admin visible selon rôle et POST falsifié refusé. UserControllerTest/UserRolesTypeTest vérifient les protections locales. |
| Émissions / écrans administratifs | `tests/Functional/AuthorizationTest.php` : mes émissions, recherche globale, boutons d’édition/suppression, accès direct à l’émission d’autrui et matrice de rôles des écrans. EmissionUsersForCategoryTest : choix des personnes selon rôle/catégorie. Ne certifie pas une protection uniforme de tous les endpoints JSON de grille. |

Chemins du tableau relatifs à `sitezinzine/` ; liens complets et méthodes dans [files.md](../files.md#tests). Les tests Controller d’actions ne sont pas des tests de navigateur ; les Functional utilisent KernelBrowser et n’exécutent pas Stimulus.

Repères d’accès à une émission : `EmissionController::index()` appelle `paginateEmissionsAdmin()` avec l’utilisateur ; `search()` utilise `findBySearchAdmin()` pour une recherche globale. `show()` est soumis à ROLE_USER sans condition de propriété ; `edit()`, `markCompleted()` et `delete()` vérifient les associations de l’émission. Dans [partials/_emission_card.html.twig](../../../sitezinzine/templates/partials/_emission_card.html.twig), `isOwner` est construit depuis emission.users ; boutons d’édition admin/super-admin/propriétaire et suppression admin/propriétaire. ROLE_EDITOR hérite de USER, sans dérogation de propriété pour ces mutations.

Navigation : `admin/navbar.html.twig` masque le menu de grille/administration sous ROLE_ADMIN et les entrées éditoriales sous ROLE_EDITOR ; `admin/user/index.html.twig` affiche la désactivation sous ROLE_SUPER_ADMIN. Les gardes d’endpoint sont celles des contrôleurs listés plus haut. GridDraftController et PendingRebroadcastController exigent eux aussi ROLE_ADMIN.

## Templates, JavaScript et tests

Templates de connexion et réinitialisation dans [security/login.html.twig](../../../sitezinzine/templates/security/login.html.twig), [forgot_password_request.html.twig](../../../sitezinzine/templates/security/forgot_password_request.html.twig), [reset_password.html.twig](../../../sitezinzine/templates/security/reset_password.html.twig) et [access_denied.html.twig](../../../sitezinzine/templates/security/access_denied.html.twig). Inscription : [registration/register.html.twig](../../../sitezinzine/templates/registration/register.html.twig), confirmation : [confirmation_email.html.twig](../../../sitezinzine/templates/registration/confirmation_email.html.twig). Administration : [admin/user/index.html.twig](../../../sitezinzine/templates/admin/user/index.html.twig), [edit.html.twig](../../../sitezinzine/templates/admin/user/edit.html.twig), [admin/profile/edit.html.twig](../../../sitezinzine/templates/admin/profile/edit.html.twig), navigation [admin/navbar.html.twig](../../../sitezinzine/templates/admin/navbar.html.twig). Aucun contrôleur Stimulus autonome d’autorisation identifié ; les décisions sont PHP/config/Twig.

Tests de parcours : [AuthenticationTest.php](../../../sitezinzine/tests/Functional/AuthenticationTest.php), [RegistrationWorkflowTest.php](../../../sitezinzine/tests/Functional/RegistrationWorkflowTest.php), [AdminUserWorkflowTest.php](../../../sitezinzine/tests/Functional/AdminUserWorkflowTest.php), [AuthorizationTest.php](../../../sitezinzine/tests/Functional/AuthorizationTest.php). [RegistrationControllerTest.php](../../../sitezinzine/tests/Controller/RegistrationControllerTest.php) couvre aussi renvoi, réponse neutre, CSRF et limitation. [UserCheckerTest.php](../../../sitezinzine/tests/Security/UserCheckerTest.php) couvre les refus, dont compte désactivé ; [UserTest.php](../../../sitezinzine/tests/Entity/UserTest.php) couvre désactivation idempotente et réactivation. [ProfileControllerTest.php](../../../sitezinzine/tests/Controller/Admin/ProfileControllerTest.php), [ProfileWorkflowTest.php](../../../sitezinzine/tests/Functional/ProfileWorkflowTest.php) et [ChangePasswordTypeTest.php](../../../sitezinzine/tests/Form/ChangePasswordTypeTest.php) couvrent email en attente, adresse actuelle conservée, changement du mot de passe et maintien de session. [ResetPasswordControllerTest.php](../../../sitezinzine/tests/Controller/ResetPasswordControllerTest.php) et [ResetPasswordWorkflowTest.php](../../../sitezinzine/tests/Functional/ResetPasswordWorkflowTest.php) couvrent demande neutre et consommation du lien. Ajouter [EmailVerifierTest.php](../../../sitezinzine/tests/Security/EmailVerifierTest.php), [AccessDeniedHandlerTest.php](../../../sitezinzine/tests/Security/AccessDeniedHandlerTest.php) et les formulaires associés. La présence de ces scénarios ne constitue pas un résultat d’exécution ; le périmètre de vérification est précisé dans [infrastructure-tests.md](infrastructure-tests.md).
