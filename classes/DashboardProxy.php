<?php
/*
 * classes/DashboardProxy.php
 * Makes sure only logged-in users can open the dashboard.
 *
 * Design pattern: PROXY
 * DashboardProxy stands in front of RealDashboard. It checks the login first,
 * and only then creates the real dashboard and passes the request on.
 */

require_once __DIR__ . "/AuthFacade.php";

// Functions that both the real dashboard and the proxy have
interface DashboardInterface
{
    public function getUser();
    public function getData();
}


// The real dashboard: loads the data, no login check
class RealDashboard implements DashboardInterface
{
    private $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getData()
    {
        // Each user type loads its own data (classes/User.php)
        return $this->user->getDashboardData();
    }
}


// The proxy: checks the login before using RealDashboard
class DashboardProxy implements DashboardInterface
{
    // Created only after the login check passes
    private $realDashboard = null;

    private function getRealDashboard()
    {
        if ($this->realDashboard != null) {
            return $this->realDashboard;
        }

        // Facade: ask who is logged in
        $user = AuthFacade::getCurrentUser();

        // Not logged in: go to the login page
        if ($user == null) {
            $_SESSION['flash'] = "Please log in to see your dashboard.";
            header("Location: login.php");
            exit;
        }

        $this->realDashboard = new RealDashboard($user);
        return $this->realDashboard;
    }

    public function getUser()
    {
        return $this->getRealDashboard()->getUser();
    }

    public function getData()
    {
        return $this->getRealDashboard()->getData();
    }
}
