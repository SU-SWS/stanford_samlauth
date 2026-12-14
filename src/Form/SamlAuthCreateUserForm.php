<?php

namespace Drupal\stanford_samlauth\Form;

use Drupal\Component\Utility\EmailValidatorInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Password\PasswordGeneratorInterface;
use Drupal\externalauth\AuthmapInterface;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a Stanford SAML Authentication form.
 */
class SamlAuthCreateUserForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('externalauth.authmap'),
      $container->get('email.validator'),
      $container->get('password_generator'),
      $container->get('entity_type.manager'),
      $container->get('plugin.manager.mail')
    );
  }

  /**
   * {@inheritdoc}
   */
  final public function __construct(protected AuthmapInterface $authmap, protected EmailValidatorInterface $emailValidator, protected PasswordGeneratorInterface $passwordGenerator, protected EntityTypeManagerInterface $entityTypeManager, protected MailManagerInterface $mailManager) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'stanford_samlauth_add_user';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = [];

    $form['sunetid'] = [
      '#type' => 'textfield',
      '#title' => $this->t('SUNetID'),
      '#description' => $this->t('Enter the SUNetID of the user you wish to add.'),
      '#required' => TRUE,
      '#element_validate' => [[static::class, 'validateSunetId']],
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#description' => $this->t("If you wish to specify the user's preferred name (instead of sunetid), enter it here."),
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#description' => $this->t('If you wish to specify an alternate email address (instead of sunetid@stanford.edu), enter it here.'),
    ];

    $form['roles'] = [
      '#type' => 'select',
      '#title' => $this->t('Roles'),
      '#description' => $this->t('Add roles to the new user account.'),
      '#options' => self::getAvailableRoles(),
      '#multiple' => TRUE,
    ];

    $form['notify'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify user of new account'),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add SUNetID User'),
    ];
    return $form;
  }

  /**
   * SunetID input validation.
   *
   * @param array $element
   *   Field element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   Submitted form state.
   * @param array $complete_form
   *   Complete form.
   */
  public static function validateSunetId(array &$element, FormStateInterface $form_state, array &$complete_form) {
    $value = $element['#value'];
    // Lowercase alphanumeric only.
    if (!preg_match('/^[a-z0-9]*$/', $value)) {
      $form_state->setError($element, t('Invalid SunetID'));
      return;
    }

    // Use the workgroup api to check for valid sunet.
    /** @var \Drupal\stanford_samlauth\Service\WorkgroupApiInterface $workgroup_api */
    $workgroup_api = \Drupal::service('stanford_samlauth.workgroup_api');
    if ($workgroup_api->connectionSuccessful() && !$workgroup_api->isSunetValid($value)) {
      $form_state->setError($element, t('Invalid SunetID'));
    }
  }

  /**
   * Get available roles, limited if the role_delegation module is enabled.
   *
   * @return array
   *   Keyed array of role id and role label.
   */
  protected static function getAvailableRoles(): array {
    if (\Drupal::moduleHandler()->moduleExists('role_delegation')) {
      /** @var \Drupal\role_delegation\DelegatableRolesInterface $role_delegation */
      $role_delegation = \Drupal::service('delegatable_roles');
      return $role_delegation->getAssignableRoles(\Drupal::currentUser());
    }
    $roles = Role::loadMultiple();
    unset($roles[RoleInterface::AUTHENTICATED_ID], $roles[RoleInterface::ANONYMOUS_ID]);
    return array_map(fn(RoleInterface $role) => $role->label(), $roles);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $sunet = strtolower(trim(Html::escape(($form_state->getValue('sunetid')))));
    $form_state->setValue('sunetid', $sunet);

    if ($this->authmap->getUid($sunet, 'samlauth')) {
      $form_state->setError($form['sunetid'], $this->t('Could not create user. Authname %name already exists. Has the user already been created with a different username but the same SUNetID?', ['%name' => $sunet]));
      return;
    }

    // If no name is specified, use the default name (sunetid + @stanford.edu).
    $name = trim(Html::escape($form_state->getValue('name'))) ?: $sunet;
    $form_state->setValue('name', $name);

    // Check that there is no user with the same name.
    $user_storage = $this->entityTypeManager->getStorage('user');
    if ($user_storage->loadByProperties(['name' => $name])) {
      $form_state->setError($form['name'], $this->t('Could not create user. Username %name already exists.', ['%name' => $name]));
    }

    // If no email was specified, we use the default ([sunetid]@stanford.edu).
    $default_email = $sunet . '@stanford.edu';
    $email = trim($form_state->getValue('email')) ?: $default_email;
    $form_state->setValue('email', $email);

    if (!$this->emailValidator->isValid($email)) {
      $form_state->setError($form['email'], $this->t('The e-mail address %email is not valid.', ['%email' => $email]));
    }

    // Check that there is no user with the same email
    // Drupal will let us create the user with a duplicate email, but
    // the user will run into issues when making changes to their profile.
    if ($user_storage->loadByProperties(['mail' => $email])) {
      $form_state->setError($form['email'], $this->t('Could not create user. Email %email already in use.', ['%email' => $email]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $new_user = User::create([
      'name' => $form_state->getValue('name'),
      'pass' => $form_state->getValue('pass', $this->passwordGenerator->generate()),
      'mail' => $form_state->getValue('email'),
      'roles' => array_values($form_state->getValue('roles')),
      'status' => 1,
    ]);
    $success = $new_user->save();

    $this->authmap->save($new_user, 'samlauth', $form_state->getValue('sunetid'));
    $this->messenger()
      ->addStatus($this->t('Successfully created SSO account for %user', ['%user' => $new_user->getAccountName()]));
    $this->logger('stanford_samlauth')
      ->info('Created User %name', ['%name' => $new_user->getAccountName()]);

    // Was the "notify" checkbox checked?
    if ($form_state->getValue('notify') && $success) {
      $this->sendAccountCreatedEmail($new_user);
      $this->messenger()->addStatus($this->t('Email sent to user'));
    }
  }

  /**
   * Send the user module's "account created by an administrator" email.
   *
   * Does what _user_mail_notify() did before Drupal 11.5 deprecated it, using
   * only the public mail manager API.
   *
   * @param \Drupal\user\UserInterface $account
   *   The new user account.
   */
  protected function sendAccountCreatedEmail(UserInterface $account): void {
    if (!$this->config('user.settings')->get('notify.register_admin_created') || !$account->getEmail()) {
      return;
    }
    $site_config = $this->config('system.site');
    $reply_to = $site_config->get('mail_notification') ?: $site_config->get('mail') ?: NULL;
    $this->mailManager->mail('user', 'register_admin_created', $account->getEmail(), $account->getPreferredLangcode(), ['account' => $account], $reply_to);
  }

}
