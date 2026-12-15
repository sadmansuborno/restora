<?php
/*
 * classes/Observer.php
 * The two basic parts of the Observer pattern.
 *
 * Design pattern: OBSERVER
 * A "subject" (Booking or Order) keeps a list of "observers".
 * When something happens (e.g. a booking is confirmed), the subject calls
 * notify(), and every observer in the list gets told about it with update().
 * Each observer then decides by itself what to do (send a message, mark a
 * payment as paid, ...). The subject does not need to know what they do.
 *
 * The observers are in classes/Observers.php.
 */

// Every observer must have this one function
interface Observer
{
    // $event = what happened, e.g. "booking_confirmed"
    // $data  = details about it (ids, names, ...)
    public function update($event, $data);
}


// Base class for anything that observers can watch (Booking, Order)
abstract class Subject
{
    // The list of observers that want to hear about changes
    private $observers = [];

    // Add an observer to the list
    public function attach(Observer $observer)
    {
        $this->observers[] = $observer;
    }

    // Remove an observer from the list
    public function detach(Observer $observer)
    {
        foreach ($this->observers as $index => $item) {
            if ($item === $observer) {
                unset($this->observers[$index]);
            }
        }
    }

    // Tell every observer in the list what happened
    protected function notify($event, $data)
    {
        foreach ($this->observers as $observer) {
            $observer->update($event, $data);
        }
    }
}
