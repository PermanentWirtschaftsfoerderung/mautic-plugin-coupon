<?php

namespace MauticPlugin\CouponBundle\Entity;

class CustomObject
{
    
    private $id;
    private $coupon;
    private $email;
    private $defaultText;
    private $qrSize;
    private $saveLocal;

    public function __construct(
        $coupon,
        $email,
        $defaultText,
        $qrSize = 200,
        $saveLocal = false
    ) {
        $this->id          = "1";         
        $this->coupon      = $coupon;
        $this->email       = $email;
        $this->defaultText = $defaultText;
        $this->qrSize      = $qrSize;
        $this->saveLocal   = $saveLocal;
    }

    // --- Setter ---
    public function setID($id)
    {
        $this->id = $id;
    }

    public function setCoupon($coupon)
    {
        $this->coupon = $coupon;
    }

    public function setEmail($email)
    {
        $this->email = $email;
    }

    public function setDefaultText($defaultText)
    {
        $this->defaultText = $defaultText;
    }

    public function setQrSize($qrSize)
    {
        $this->qrSize = (int) $qrSize;
    }

    public function setSaveLocal($saveLocal)
    {
        $this->saveLocal = (bool) $saveLocal;
    }

    // --- Getter ---
    public function getID()
    {
        return $this->id;
    }

    public function getCoupon()
    {
        return $this->coupon;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getDefaultText()
    {
        return $this->defaultText;
    }

    public function getQrSize()
    {
        return $this->qrSize;
    }

    public function getSaveLocal()
    {
        return $this->saveLocal;
    }

}
