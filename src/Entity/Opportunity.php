<?php

namespace App\Entity;

use App\Repository\OpportunityRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;
use App\Entity\OpportunityFile;
use App\Entity\Notification;
use App\Entity\TechnicianFile;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: OpportunityRepository::class)]
class Opportunity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $name = null;
    
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $title = null;
    
    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $company = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $contact = null;

    #[ORM\Column(type: 'integer')]
    private ?int $value = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $probability = null;

    #[ORM\Column(type: 'date')]
    private ?\DateTimeInterface $closeDate = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $technicianDeclineMessage = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $financeDeclineMessage = null;

    #[ORM\Column(type: 'string', length: 50, nullable: false)]
    private ?string $status = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $createdBy = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => false])]
    private ?bool $notifiedToAdmin = false;
    
    #[ORM\Column(name: 'notified_to_technician', type: 'boolean', nullable: false, options: ['default' => false])]
    private ?bool $notifiedToTechnician = false;
    
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'opportunity_declined_technicians')]
    private Collection $declinedTechnicians;

    #[ORM\OneToMany(mappedBy: 'opportunity', targetEntity: OpportunityFile::class, cascade: ['persist', 'remove'])]
    private Collection $files;

    #[ORM\OneToMany(mappedBy: 'opportunity', targetEntity: Notification::class, cascade: ['persist', 'remove'])]
    private Collection $notifications;

    #[ORM\OneToMany(mappedBy: 'opportunity', targetEntity: TechnicianFile::class, cascade: ['persist', 'remove'])]
    private Collection $technicianFiles;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $assignedTechnician = null;

    #[ORM\Column(name: 'notified_to_finance', type: 'boolean', nullable: false, options: ['default' => false])]
    private ?bool $notifiedToFinance = false;
    
    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $assignedFinance = null;
    
    #[ORM\Column(name: 'finance_status', type: 'string', length: 50, nullable: true)]
    private ?string $financeStatus = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getCompany(): ?string
    {
        return $this->company;
    }

    public function setCompany(?string $company): self
    {
        $this->company = $company;

        return $this;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(?string $contact): self
    {
        $this->contact = $contact;

        return $this;
    }

    public function getValue(): ?int
    {
        return $this->value;
    }

    public function setValue(?int $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function getProbability(): ?int
    {
        return $this->probability;
    }

    public function setProbability(?int $probability): self
    {
        $this->probability = $probability;
        return $this;
    }

    public function getCloseDate(): ?\DateTimeInterface
    {
        return $this->closeDate;
    }

    public function setCloseDate(?\DateTimeInterface $closeDate): self
    {
        $this->closeDate = $closeDate;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getNotifiedToAdmin(): ?bool
    {
        return $this->notifiedToAdmin;
    }

    public function setNotifiedToAdmin(?bool $notifiedToAdmin): self
    {
        $this->notifiedToAdmin = $notifiedToAdmin;

        return $this;
    }
    
    public function getNotifiedToTechnician(): ?bool
    {
        return $this->notifiedToTechnician;
    }

    public function setNotifiedToTechnician(?bool $notifiedToTechnician): self
    {
        $this->notifiedToTechnician = $notifiedToTechnician;
        
        return $this;
    }
    
    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }
    
    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function __construct()
    {
        $this->notifiedToAdmin = false;
        $this->notifiedToTechnician = false;
        $this->notifiedToFinance = false;
        $this->files = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->declinedTechnicians = new ArrayCollection();
        $this->technicianFiles = new ArrayCollection();
        $this->assignedTechnician = null;
        $this->assignedFinance = null;
        $this->financeStatus = null;
        $this->createdAt = new \DateTime();
    }
    
    /**
     * @return Collection<int, User>
     */
    public function getDeclinedTechnicians(): Collection
    {
        return $this->declinedTechnicians;
    }
    
    public function addDeclinedBy(User $technician, string $reason = ''): self
    {
        if (!$this->declinedTechnicians->contains($technician)) {
            $this->declinedTechnicians->add($technician);
            // You could also log the reason in a separate entity if needed
        }
        
        return $this;
    }
    
    public function removeDeclinedBy(User $technician): self
    {
        $this->declinedTechnicians->removeElement($technician);
        
        return $this;
    }
    
    public function isDeclinedBy(User $technician): bool
    {
        return $this->declinedTechnicians->contains($technician);
    }

    /**
     * @return Collection<int, TechnicianFile>
     */
    public function getTechnicianFiles(): Collection
    {
        return $this->technicianFiles;
    }

    public function addTechnicianFile(TechnicianFile $technicianFile): self
    {
        if (!$this->technicianFiles->contains($technicianFile)) {
            $this->technicianFiles->add($technicianFile);
            $technicianFile->setOpportunity($this);
        }

        return $this;
    }

    public function removeTechnicianFile(TechnicianFile $technicianFile): self
    {
        if ($this->technicianFiles->removeElement($technicianFile)) {
            // set the owning side to null (unless already changed)
            if ($technicianFile->getOpportunity() === $this) {
                $technicianFile->setOpportunity(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OpportunityFile>
     */
    public function getFiles(): Collection
    {
        return $this->files;
    }

    public function addFile(OpportunityFile $file): self
    {
        if (!$this->files->contains($file)) {
            $this->files->add($file);
            $file->setOpportunity($this);
        }

        return $this;
    }

    public function removeFile(OpportunityFile $file): self
    {
        if ($this->files->removeElement($file)) {
            // set the owning side to null (unless already changed)
            if ($file->getOpportunity() === $this) {
                $file->setOpportunity(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): self
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setOpportunity($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): self
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getOpportunity() === $this) {
                $notification->setOpportunity(null);
            }
        }

        return $this;
    }

    public function getAssignedTechnician(): ?User
    {
        return $this->assignedTechnician;
    }

    public function setAssignedTechnician(?User $assignedTechnician): self
    {
        $this->assignedTechnician = $assignedTechnician;

        return $this;
    }

    public function getNotifiedToFinance(): ?bool
    {
        return $this->notifiedToFinance;
    }

    public function setNotifiedToFinance(?bool $notifiedToFinance): self
    {
        $this->notifiedToFinance = $notifiedToFinance;
        
        return $this;
    }

    public function getAssignedFinance(): ?User
    {
        return $this->assignedFinance;
    }

    public function setAssignedFinance(?User $assignedFinance): self
    {
        $this->assignedFinance = $assignedFinance;

        return $this;
    }

    public function getFinanceStatus(): ?string
    {
        return $this->financeStatus;
    }

    public function setFinanceStatus(?string $financeStatus): self
    {
        $this->financeStatus = $financeStatus;

        return $this;
    }

    public function getTechnicianDeclineMessage(): ?string
    {
        return $this->technicianDeclineMessage;
    }

    public function setTechnicianDeclineMessage(?string $technicianDeclineMessage): self
    {
        $this->technicianDeclineMessage = $technicianDeclineMessage;

        return $this;
    }

    public function getFinanceDeclineMessage(): ?string
    {
        return $this->financeDeclineMessage;
    }

    public function setFinanceDeclineMessage(?string $financeDeclineMessage): self
    {
        $this->financeDeclineMessage = $financeDeclineMessage;

        return $this;
    }
}
